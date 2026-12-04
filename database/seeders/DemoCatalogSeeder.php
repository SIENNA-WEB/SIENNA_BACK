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
            ['Camiseta oversized', 1, 299, 'CAM-OV'],
            ['Camiseta estampada', 1, 349, 'CAM-ES'],
            ['Camiseta cuello V', 1, 249, 'CAM-CV'],
            ['Pantalon recto', 2, 599, 'PAN-RE'],
            ['Pantalon jogger', 2, 499, 'PAN-JO'],
            ['Pantalon casual', 2, 649, 'PAN-CA'],
            ['Sudadera con capucha', 3, 699, 'SUD-CA'],
            ['Sudadera clasica', 3, 549, 'SUD-CL'],
            ['Chamarra casual', 4, 899, 'CHA-CA'],
        ];

        foreach ($products as [$name, $categoryId, $price, $sku]) {

            $category = Category::findOrFail($categoryId);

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