<?php

namespace Database\Seeders;

use App\Models\ProductImage;
use App\Models\Variant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ProductImageSeeder extends Seeder
{
    public function run(): void
    {
        $images = [
            [
                'sku' => 'CAM-S-BLA',
                'path' => 'products/CAM-S-BLA/main.webp',
                'sort_order' => 0,
                'alt' => 'Camiseta básica blanca',
                'is_primary' => true,
            ],
            [
                'sku' => 'PAN-M-NEG',
                'path' => 'products/PAN-M-NEG/main.webp',
                'sort_order' => 0,
                'alt' => 'Pantalón cargo negro',
                'is_primary' => true,
            ],
            [
                'sku' => 'SUD-M-GRI',
                'path' => 'products/SUD-M-GRI/main.webp',
                'sort_order' => 0,
                'alt' => 'Sudadera oversize gris',
                'is_primary' => true,
            ],
        ];

        $disk = Storage::disk('public');

        foreach ($images as $image) {
            $variant = Variant::where('sku', $image['sku'])->first();

            if (!$variant) {
                $this->command->warn(
                    "Variante no encontrada: {$image['sku']}"
                );

                continue;
            }

            if (!$disk->exists($image['path'])) {
                $this->command->warn(
                    "Imagen no encontrada: {$image['path']}"
                );

                continue;
            }

            ProductImage::updateOrCreate(
                [
                    'product_id' => $variant->product_id,
                    'path' => $image['path'],
                ],
                [
                    'variant_id' => $variant->id,
                    'sort_order' => $image['sort_order'],
                    'alt' => $image['alt'],
                    'is_primary' => $image['is_primary'],
                ]
            );
        }
    }
}