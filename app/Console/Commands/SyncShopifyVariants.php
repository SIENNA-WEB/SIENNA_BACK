<?php

namespace App\Console\Commands;

use App\Models\Variant;
use App\Services\ShopifyService;
use Illuminate\Console\Command;

class SyncShopifyVariants extends Command
{
    protected $signature = 'shopify:sync-variants
                            {--apply : Guardar identificadores}';

    protected $description =
        'Relacionar variantes de Laravel y Shopify mediante SKU';

    public function handle(ShopifyService $shopify): int
    {
        $query = <<<'GRAPHQL'
        query Variants($cursor: String) {
            productVariants(first: 100, after: $cursor) {
                nodes {
                    id
                    sku
                    price
                    inventoryQuantity
                }
                pageInfo {
                    hasNextPage
                    endCursor
                }
            }
        }
        GRAPHQL;

        $cursor = null;
        $remote = [];
        $duplicates = [];

        do {
            $data = $shopify->admin($query, [
                'cursor' => $cursor,
            ]);

            $connection = $data['productVariants'];

            foreach ($connection['nodes'] as $node) {
                $sku = $node['sku'];

                if (!$sku) {
                    continue;
                }

                if (isset($remote[$sku])) {
                    $duplicates[$sku] = true;
                }

                $remote[$sku] = $node;
            }

            $cursor = $connection['pageInfo']['endCursor'];

        } while ($connection['pageInfo']['hasNextPage']);

        $matched = 0;
        $missing = 0;
        $conflicts = 0;

        foreach (Variant::with('inventory')->get() as $variant) {

            if (isset($duplicates[$variant->sku])) {
                $this->error("SKU duplicado: {$variant->sku}");
                $conflicts++;
                continue;
            }

            $node = $remote[$variant->sku] ?? null;

            if (!$node) {
                $this->warn("Sin coincidencia: {$variant->sku}");
                $missing++;
                continue;
            }

            if (
                $variant->shopify_variant_gid &&
                $variant->shopify_variant_gid !== $node['id']
            ) {
                $this->error("GID en conflicto: {$variant->sku}");
                $conflicts++;
                continue;
            }

            if (Variant::where('shopify_variant_gid', $node['id'])
                ->where('id', '!=', $variant->id)->exists()) {
                $this->error("GID ya asignado: {$variant->sku}");
                $conflicts++;
                continue;
            }

            if ($this->option('apply')) {
                $variant->update([
                    'shopify_variant_gid' => $node['id'],
                ]);
            }

            if (
                (int) round((float) $variant->price * 100) !==
                (int) round((float) $node['price'] * 100)
            ) {
                $this->warn(
                    "Precio diferente: {$variant->sku}"
                );
            }

            if (
                $variant->inventory &&
                $node['inventoryQuantity'] !== null &&
                $variant->inventory->stock !==
                    (int) $node['inventoryQuantity']
            ) {
                $this->warn(
                    "Inventario diferente: {$variant->sku}"
                );
            }

            $this->info("Coincidencia: {$variant->sku}");
            $matched++;
        }

        $this->newLine();

        $this->table(
            ['Resultado', 'Cantidad'],
            [
                ['SKU en Shopify', count($remote)],
                ['Coincidencias', $matched],
                ['Sin coincidencia', $missing],
                ['Conflictos', $conflicts],
            ]
        );

        if (!$this->option('apply')) {
            $this->warn(
                'Modo consulta: no se modificó la BD.'
            );
        }

        return $conflicts > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}