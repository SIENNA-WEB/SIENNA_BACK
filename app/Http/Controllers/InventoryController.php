<?php

namespace App\Http\Controllers;

use App\Models\Variant;

class InventoryController extends Controller
{
    public function availability(int $id)
    {
        $variant = Variant::whereHas(
            'product',
            fn ($query) => $query->where('active', true)
        )
        ->with('inventory')
        ->findOrFail($id);

        $available = $variant->inventory?->available ?? 0;

        return response()->json([
            'variant_id' => $variant->id,
            'sku' => $variant->sku,
            'stock' => $available,
            'available' => $available > 0,
            'status' => $available > 0
                ? 'available'
                : 'out_of_stock',
        ]);
    }
}