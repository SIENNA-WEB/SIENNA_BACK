<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Http\Requests\AdjustInventoryRequest;
use Illuminate\Support\Facades\DB;

class AdminInventoryController extends Controller
{
    public function index()
    {
        $inventories = Inventory::with('variant.product')
            ->orderBy('variant_id')
            ->paginate(50);

        return response()->json([
            'items' => $inventories->getCollection()->map(
                fn ($inventory) => [
                    'variant_id' => $inventory->variant_id,
                    'variant' => $inventory->variant,
                    'stock' => $inventory->stock,
                    'reserved' => $inventory->reserved,
                    'available' => $inventory->available,
                ]
            ),
            'meta' => [
                'current_page' => $inventories->currentPage(),
                'last_page' => $inventories->lastPage(),
                'per_page' => $inventories->perPage(),
                'total' => $inventories->total(),
            ],
        ]);
    }

    public function update(
        AdjustInventoryRequest $request,
        int $variantId
    ) {
        $data = $request->validated();

        return DB::transaction(function () use (
            $request,
            $variantId,
            $data
        ) {
            $inventory = Inventory::where('variant_id', $variantId)
                ->lockForUpdate()
                ->firstOrFail();

            $newStock = (int) $data['stock'];

            abort_if($newStock < $inventory->reserved, 409);

            $difference = $newStock - $inventory->stock;

            if ($difference !== 0) {
                $inventory->update([
                    'stock' => $newStock,
                ]);

                InventoryMovement::create([
                    'variant_id' => $variantId,
                    'movement_type' => $difference > 0
                        ? 'adjustment_in'
                        : 'adjustment_out',
                    'quantity' => abs($difference),
                    'reason' => $data['reason'],
                    'movement_date' => now(),
                    'user_id' => $request->user()->id,
                ]);
            }

            return response()->json([
                'message' => 'Inventario actualizado correctamente.',
                'variant_id' => $variantId,
                'stock' => $inventory->stock,
                'reserved' => $inventory->reserved,
                'available' => $inventory->available,
            ]);
        }, 3);
    }

    public function movements(int $variantId)
    {
        Inventory::where('variant_id', $variantId)
            ->firstOrFail();

        $movements = InventoryMovement::with(
            'user:id,name,last_name'
        )
            ->where('variant_id', $variantId)
            ->orderByDesc('movement_date')
            ->orderByDesc('id')
            ->paginate(50);

        return response()->json([
            'items' => $movements->items(),
            'meta' => [
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
                'per_page' => $movements->perPage(),
                'total' => $movements->total(),
            ],
        ]);
    }
}