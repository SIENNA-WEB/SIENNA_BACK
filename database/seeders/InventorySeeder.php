<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\Variant;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $stocks = [
            'CAM-S-BLA' => 20,
            'CAM-M-NEG' => 0,
            'PAN-M-NEG' => 15,
            'PAN-L-VER' => 2,
            'SUD-M-GRI' => 10,
            'SUD-XL-NEG' => 0,
            'CHA-S-AZU' => 8,
            'CHA-L-AZU' => 5,
        ];

        foreach ($stocks as $sku => $stock) {
            $variant = Variant::where('sku', $sku)->firstOrFail();

            Inventory::firstOrCreate(
                ['variant_id' => $variant->id],
                [
                    'stock' => $stock,
                    'reserved' => 0,
                ]
            );
        }
    }
}