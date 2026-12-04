<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminVariantRequest;
use App\Models\Variant;
use App\Models\Inventory;
use Illuminate\Support\Facades\DB;

class AdminVariantController extends Controller
{
    public function index()
    {
        $variants = Variant::with([
            'product',
            'inventory',
        ])
            ->orderByDesc('id')
            ->paginate(50);

        return response()->json([
            'items' => $variants->items(),
            'meta' => [
                'current_page' => $variants->currentPage(),
                'last_page' => $variants->lastPage(),
                'per_page' => $variants->perPage(),
                'total' => $variants->total(),
            ],
        ]);
    }

    public function store(AdminVariantRequest $request)
    {
        return DB::transaction(function () use ($request) {

            $variant = Variant::create($request->validated());

            Inventory::create([
                'variant_id' => $variant->id,
                'stock' => 0,
                'reserved' => 0,
            ]);

            return response()->json([
                'message' => 'Variante creada correctamente.',
                'variant' => $variant->refresh()->load('inventory'),
            ], 201);
        });
    }

    public function update(AdminVariantRequest $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $variant = Variant::lockForUpdate()->findOrFail($id);

            $data = $request->validated();

            $inventory = Inventory::where('variant_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if (array_key_exists('active', $data)
                && !$data['active']) {

                abort_if($inventory->reserved > 0, 409);
            }

            if (isset($data['sku']) && $data['sku'] !== $variant->sku) {
                abort(409, 'El SKU de una variante existente no puede cambiarse.');
            }

            $variant->update($data);

            return response()->json([
                'message' => 'Variante actualizada correctamente.',
                'variant' => $variant->refresh()->load('inventory'),
            ]);
        });
    }

    public function destroy(int $id)
    {
        return DB::transaction(function () use ($id) {

            $variant = Variant::lockForUpdate()->findOrFail($id);

            $inventory = Inventory::where('variant_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($inventory->reserved > 0, 409);

            $variant->update([
                'active' => false,
            ]);

            return response()->noContent();
        });
    }
}