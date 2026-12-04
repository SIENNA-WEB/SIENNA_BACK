<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Variant;
use App\Models\Inventory;
use Illuminate\Database\Seeder;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['Camiseta oversized', 'Camisetas', 299, 'CAM-OV'],
            ['Camiseta estampada', 'Camisetas', 349, 'CAM-ES'],
            ['Camiseta cuello V', 'Camisetas', 249, 'CAM-CV'],
            ['Pantalon recto', 'Pantalones', 599, 'PAN-RE'],
            ['Pantalon jogger', 'Pantalones', 499, 'PAN-JO'],
            ['Pantalon casual', 'Pantalones', 649, 'PAN-CA'],
            ['Sudadera con capucha', 'Sudaderas', 699, 'SUD-CA'],
            ['Sudadera clasica', 'Sudaderas', 549, 'SUD-CL'],
            ['Chamarra casual', 'Chamarras', 899, 'CHA-CA'],
        ];

        foreach ($products as [$name, $categoryName, $price, $sku]) {

            $category = Category::where('name', $categoryName)
                ->firstOrFail();

            $product = Product::firstOrCreate(
                [
                    'name' => $name,
                    'category_id' => $category->id,
                ],
                [
                    'description' => "Prenda de la coleccion Sienna: $name.",
                    'brand' => 'Sienna',
                    'active' => true,
                ]
            );

            foreach (['S', 'M', 'L'] as $size) {

                $variant = Variant::firstOrCreate(
                    [
                        'sku' => "$sku-$size-NEG",
                    ],
                    [
                        'product_id' => $product->id,
                        'size' => $size,
                        'color' => 'Negro',
                        'gender' => 'Unisex',
                        'price' => $price,
                    ]
                );

                Inventory::firstOrCreate(
                    [
                        'variant_id' => $variant->id,
                    ],
                    [
                        'stock' => 15,
                        'reserved' => 0,
                    ]
                );
            }
        }
    }
}