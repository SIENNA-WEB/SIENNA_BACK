<?php

namespace App\Console\Commands;

use App\Models\Variant;
use App\Services\ShopifyCatalogCompatibilityReport;
use App\Services\ShopifyService;
use Illuminate\Console\Command;

class ShopifyCatalogDryRun extends Command
{
    protected $signature = 'shopify:catalog-dry-run';

    protected $description =
        'Inspeccionar catálogo Shopify y compatibilidad local sin modificar datos';

    public function handle(
        ShopifyService $shopify,
        ShopifyCatalogCompatibilityReport $report
    ): int {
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
        $skus = [];
        $variantCount = 0;

        foreach ($products as $product) {
            foreach ($product['variants']['nodes'] as $variant) {
                $variantCount++;
                $sku = trim((string) ($variant['sku'] ?? ''));
                if ($sku === '') {
                    continue;
                }

                $key = strtolower($sku);
                $skuCounts[$key] = ($skuCounts[$key] ?? 0) + 1;
                $skus[$key] = $sku;
            }
        }

        $duplicateSkus = array_fill_keys(
            array_keys(array_filter($skuCounts, fn (int $count) => $count > 1)),
            true
        );
        $localSkus = Variant::query()
            ->whereIn('sku', array_values($skus))
            ->pluck('sku')
            ->map(fn (string $sku) => strtolower($sku))
            ->unique()
            ->all();
        $localSkuSet = array_fill_keys($localSkus, true);

        $this->info('DRY-RUN: no modifica datos del catálogo ni descarga imágenes.');
        $this->line('Productos Shopify: ' . count($products));
        $this->line('Variantes Shopify: ' . $variantCount);
        $this->line('SKU únicos con valor: ' . count($skus));
        $this->line('SKU duplicados en Shopify: ' . count($duplicateSkus));
        $this->line('SKU que ya existen localmente: ' . count($localSkuSet));
        $this->newLine();

        $summary = [];
        $incomplete = false;

        foreach ($products as $product) {
            $result = $report->inspect($product, $duplicateSkus);
            $summary[] = [
                $result['title'],
                $result['status'],
                $result['product_type'],
                $result['vendor'],
                $result['variant_count'],
                $result['image_count'],
                $result['front_sku_compatible'] ? 'Sí' : 'No',
                $result['front_category'],
                implode(', ', $result['front_subcategories']) ?: '(ninguna)',
                $result['front_marker_present'] ? 'Sí' : 'No',
                count($result['issues']),
            ];

            if (
                ($product['variants']['pageInfo']['hasNextPage'] ?? false) === true ||
                ($product['images']['pageInfo']['hasNextPage'] ?? false) === true
            ) {
                $incomplete = true;
            }
        }

        $this->table(
            [
                'Producto',
                'Estado',
                'productType',
                'Marca',
                'Variantes',
                'Imágenes',
                'SKU Front',
                'Categoría Front',
                'Subcategoría Front',
                'Tag Front',
                'Observaciones',
            ],
            $summary
        );

        foreach ($products as $product) {
            $result = $report->inspect($product, $duplicateSkus);
            $this->newLine();
            $this->line("Shopify ID: {$result['shopify_id']} — {$result['title']}");
            $this->line(sprintf(
                '  Mapeo Front: %s / %s (origen subcategoría: %s)',
                $result['front_category'],
                implode(', ', $result['front_subcategories']) ?: '(ninguna)',
                $result['front_subcategory_source'] !== ''
                    ? $result['front_subcategory_source']
                    : 'no detectada'
            ));

            foreach ($result['variants'] as $variant) {
                $this->line(sprintf(
                    '  SKU %s | talla %s | color %s | precio %s | stock Shopify %s',
                    $variant['sku'],
                    $variant['size'],
                    $variant['color'],
                    $variant['price'],
                    $variant['stock']
                ));
            }

            foreach ($result['images'] as $image) {
                $this->line(sprintf(
                    '  Imagen: %s%s',
                    $image['url'] !== '' ? $image['url'] : '(sin URL)',
                    $image['alt_text'] !== '' ? ' | alt: ' . $image['alt_text'] : ''
                ));
            }

            foreach ($result['issues'] as $issue) {
                $this->warn('  - ' . $issue);
            }

            if (!$result['front_marker_present']) {
                $this->line('  - Falta el tag interno catalogo-sienna-v62; el importador podría añadirlo.');
            }
        }

        if ($incomplete) {
            $this->error('Hay productos con más de 100 variantes o 50 imágenes; el reporte requiere paginación adicional.');

            return self::FAILURE;
        }

        if ($products === []) {
            $this->warn('Shopify no devolvió productos.');
        }

        $this->newLine();
        $this->warn('Este comando no importa productos ni variantes. Revisa las diferencias antes de decidir el mapeo.');

        return self::SUCCESS;
    }
}
