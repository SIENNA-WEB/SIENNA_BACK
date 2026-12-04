<?php

namespace App\Console\Commands;

use App\Services\ShopifyCatalogCompatibilityReport;
use App\Services\ShopifyCatalogImporter;
use App\Services\ShopifyService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

class ShopifyCatalogImport extends Command
{
    protected $signature = 'shopify:import-catalog
                            {--apply : Confirmar e importar productos compatibles}';

    protected $description =
        'Previsualizar el catálogo Shopify; importar solo con --apply';

    public function handle(
        ShopifyService $shopify,
        ShopifyCatalogCompatibilityReport $report,
        ShopifyCatalogImporter $importer
    ): int {
        if (
            $this->option('apply') &&
            (!$importer->productGidColumnExists() || !$importer->variantGidColumnExists())
        ) {
            $this->error(
                'Falta una migración de GID de Shopify. Respalda la base y aplica ambas migraciones antes de importar.'
            );

            return self::FAILURE;
        }

        $query = <<<'GRAPHQL'
        query Products($cursor: String) {
            products(first: 5, after: $cursor) {
                nodes {
                    id
                    title
                    descriptionHtml
                    vendor
                    productType
                    status
                    tags
                    variants(first: 100) {
                        nodes {
                            id
                            sku
                            price
                            inventoryQuantity
                            selectedOptions {
                                name
                                value
                            }
                        }
                        pageInfo {
                            hasNextPage
                        }
                    }
                    images(first: 50) {
                        nodes {
                            url
                            altText
                            width
                            height
                        }
                        pageInfo {
                            hasNextPage
                        }
                    }
                }
                pageInfo {
                    hasNextPage
                    endCursor
                }
            }
        }
        GRAPHQL;

        $products = [];
        $cursor = null;

        do {
            $data = $shopify->admin($query, ['cursor' => $cursor]);
            $connection = $data['products'] ?? null;

            if (
                !is_array($connection) ||
                !is_array($connection['nodes'] ?? null) ||
                !is_array($connection['pageInfo'] ?? null)
            ) {
                $this->error('Shopify devolvió una conexión de productos incompleta.');

                return self::FAILURE;
            }

            foreach ($connection['nodes'] as $product) {
                if (
                    !is_array($product) ||
                    !is_array($product['variants']['nodes'] ?? null) ||
                    !is_array($product['variants']['pageInfo'] ?? null) ||
                    !is_array($product['images']['nodes'] ?? null) ||
                    !is_array($product['images']['pageInfo'] ?? null)
                ) {
                    $this->error('Shopify devolvió un producto con datos incompletos.');

                    return self::FAILURE;
                }

                $products[] = $product;
            }

            $pageInfo = $connection['pageInfo'];
            if (!is_bool($pageInfo['hasNextPage'] ?? null)) {
                $this->error('Shopify devolvió información de paginación incompleta.');

                return self::FAILURE;
            }

            if ($pageInfo['hasNextPage']) {
                $nextCursor = $pageInfo['endCursor'] ?? null;
                if (!is_string($nextCursor) || $nextCursor === '') {
                    $this->error('Shopify indicó otra página sin cursor válido.');

                    return self::FAILURE;
                }
                $cursor = $nextCursor;
            } else {
                $cursor = null;
            }
        } while ($cursor !== null);

        $skuCounts = [];
        foreach ($products as $product) {
            foreach ($product['variants']['nodes'] as $variant) {
                $sku = trim((string) ($variant['sku'] ?? ''));
                if ($sku !== '') {
                    $key = strtolower($sku);
                    $skuCounts[$key] = ($skuCounts[$key] ?? 0) + 1;
                }
            }
        }
        $duplicateSkus = array_fill_keys(
            array_keys(array_filter($skuCounts, fn (int $count) => $count > 1)),
            true
        );

        $plans = [];
        $productGids = [];
        $variantGidCounts = [];
        $hasIncompleteData = false;

        foreach ($products as $product) {
            foreach ($product['variants']['nodes'] as $variant) {
                $gid = trim((string) ($variant['id'] ?? ''));
                if ($gid !== '') {
                    $variantGidCounts[$gid] = ($variantGidCounts[$gid] ?? 0) + 1;
                }
            }
        }
        $duplicateVariantGids = array_fill_keys(
            array_keys(array_filter(
                $variantGidCounts,
                fn (int $count) => $count > 1
            )),
            true
        );

        foreach ($products as $product) {
            $gid = trim((string) ($product['id'] ?? ''));
            if ($gid === '' || isset($productGids[$gid])) {
                $this->error('Shopify devolvió un GID de producto vacío o duplicado.');

                return self::FAILURE;
            }
            $productGids[$gid] = true;

            $reportResult = $report->inspect($product, $duplicateSkus);
            $imagePlan = $importer->planImages($product);
            $alreadyImported = $importer->isImported($gid);
            $conflicts = $alreadyImported ? [] : array_merge(
                $importer->localConflicts($product),
                $importer->categoryIssues($reportResult['front_category'])
            );
            $issues = array_values(array_unique(array_merge(
                $reportResult['issues'],
                $imagePlan['issues'],
                $conflicts
            )));
            foreach ($product['variants']['nodes'] as $variant) {
                if (isset($duplicateVariantGids[(string) ($variant['id'] ?? '')])) {
                    $issues[] = 'GID de variante duplicado en el catálogo Shopify.';
                    break;
                }
            }
            $variantPagesIncomplete =
                ($product['variants']['pageInfo']['hasNextPage'] ?? false) === true;
            $imagePagesIncomplete =
                ($product['images']['pageInfo']['hasNextPage'] ?? false) === true;

            if ($variantPagesIncomplete || $imagePagesIncomplete) {
                $issues[] = 'Shopify devolvió más variantes o imágenes que las consultadas.';
                $hasIncompleteData = true;
            }

            $plans[] = [
                'product' => $product,
                'report' => $reportResult,
                'image_plan' => $imagePlan,
                'already_imported' => $alreadyImported,
                'issues' => $issues,
            ];
        }

        $variantCount = array_sum(array_map(
            fn (array $product) => count($product['variants']['nodes']),
            $products
        ));
        $imageCount = array_sum(array_map(
            fn (array $product) => count($product['images']['nodes']),
            $products
        ));

        $this->info($this->option('apply')
            ? 'MODO APPLY: primero se validó el catálogo completo.'
            : 'DRY-RUN: no modifica datos ni descarga imágenes.');
        $this->line('Productos Shopify: ' . count($products));
        $this->line('Variantes Shopify: ' . $variantCount);
        $this->line('Imágenes Shopify: ' . $imageCount);
        $this->line('SKU duplicados en Shopify: ' . count($duplicateSkus));
        $this->line('Columnas GID: ' . (
            $importer->productGidColumnExists() && $importer->variantGidColumnExists()
                ? 'disponibles'
                : 'falta migración'
        ));
        $this->newLine();

        $rows = [];
        $blockedCount = 0;
        $pendingCount = 0;
        $pendingVariantCount = 0;
        foreach ($plans as $plan) {
            if ($plan['already_imported']) {
                $status = 'Ya importado';
            } elseif ($plan['issues'] !== []) {
                $status = 'Bloqueado';
                $blockedCount++;
            } else {
                $status = 'Listo';
                $pendingCount++;
                $pendingVariantCount += $plan['report']['variant_count'];
            }

            $rows[] = [
                $plan['report']['title'],
                $status,
                $plan['report']['variant_count'],
                $plan['report']['image_count'],
                count($plan['issues']),
            ];
        }

        $this->table(
            ['Producto', 'Estado', 'Variantes', 'Imágenes', 'Observaciones'],
            $rows
        );

        foreach ($plans as $plan) {
            $this->newLine();
            $this->line(
                $plan['report']['shopify_id'] . ' — ' . $plan['report']['title']
            );

            foreach ($plan['issues'] as $issue) {
                $this->warn('  - ' . $issue);
            }
        }

        if ($products === []) {
            $this->warn('Shopify no devolvió productos.');
        }

        if ($hasIncompleteData) {
            $this->error('No se puede importar mientras la consulta del catálogo esté incompleta.');

            return self::FAILURE;
        }

        if (!$this->option('apply')) {
            $this->warn('Usa --apply solo después de revisar este reporte y respaldar la base.');

            return self::SUCCESS;
        }

        if ($blockedCount > 0) {
            $this->error("Importación cancelada: {$blockedCount} producto(s) tienen observaciones.");

            return self::FAILURE;
        }

        if ($pendingCount === 0) {
            $this->info('No hay productos nuevos compatibles para importar.');

            return self::SUCCESS;
        }

        if (!$this->confirm(
            "Se importarán {$pendingCount} productos nuevos y {$pendingVariantCount} variantes. ¿Continuar?"
        )) {
            $this->warn('Importación cancelada; no se modificaron datos.');

            return self::SUCCESS;
        }

        $imported = 0;
        foreach ($plans as $plan) {
            if ($plan['already_imported']) {
                continue;
            }

            try {
                $importer->importProduct(
                    $plan['product'],
                    $plan['report'],
                    $plan['image_plan']
                );
            } catch (RuntimeException | ConnectionException $exception) {
                $this->error(
                    "No se pudo importar {$plan['report']['title']}: {$exception->getMessage()}"
                );

                return self::FAILURE;
            }

            $this->info('Importado: ' . $plan['report']['title']);
            $imported++;
        }

        $this->info("Importación terminada: {$imported} producto(s).");

        return self::SUCCESS;
    }
}
