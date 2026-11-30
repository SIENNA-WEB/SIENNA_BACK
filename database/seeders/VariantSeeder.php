<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Variant;
use Illuminate\Database\Seeder;

class VariantSeeder extends Seeder
{
    public function run(): void
    {
        $variants = [
            ['Camiseta basica', 'S', 'Blanco', 199.00, 'CAM-S-BLA'],
            ['Camiseta basica', 'M', 'Negro', 199.00, 'CAM-M-NEG'],
            ['Pantalon cargo', 'M', 'Negro', 549.00, 'PAN-M-NEG'],
            ['Pantalon cargo', 'L', 'Verde', 549.00, 'PAN-L-VER'],
            ['Sudadera oversize', 'M', 'Gris', 499.00, 'SUD-M-GRI'],
            ['Sudadera oversize', 'XL', 'Negro', 499.00, 'SUD-XL-NEG'],
            ['Chamarra de mezclilla', 'S', 'Azul', 799.00, 'CHA-S-AZU'],
            ['Chamarra de mezclilla', 'L', 'Azul', 799.00, 'CHA-L-AZU'],
        ];

        foreach ($variants as $data) {
            [$productName, $size, $color, $price, $sku] = $data;

            $product = Product::where(
                'name',
                $productName
            )->firstOrFail();

            Variant::updateOrCreate(
                ['sku' => $sku],
                [
                    'product_id' => $product->id,
                    'size' => $size,
                    'color' => $color,
                    'gender' => 'Unisex',
                    'price' => $price,
                ]
            );
        }
    }
}