<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Cart;
use App\Models\Inventory;
use App\Models\Variant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = $this->getCart($request);

        return response()->json(
            $this->cartData($cart)
        );
    }

    public function store(StoreCartItemRequest $request)
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $data) {

            $cart = $this->getCart($request);

            $cart = Cart::lockForUpdate()->findOrFail($cart->id);

            $variant = $this->getActiveVariant($data['variant_id']);

            $current = $cart->variants()
                ->where('variants.id', $variant->id)
                ->first();

            $quantity = ($current?->pivot->quantity ?? 0)
                + (int) $data['qty'];

            $this->validateStock($variant, $quantity);

            if ($current) {
                $cart->variants()->updateExistingPivot(
                    $variant->id,
                    ['quantity' => $quantity]
                );
            } else {
                $cart->variants()->attach(
                    $variant->id,
                    ['quantity' => $quantity]
                );
            }

            return response()->json(
                $this->cartData($cart),
                201
            );
        });
    }

    public function update(UpdateCartItemRequest $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $cart = $this->getCart($request);

            $cart = Cart::lockForUpdate()->findOrFail($cart->id);

            $item = $cart->variants()
                ->where('variants.id', $id)
                ->firstOrFail();

            $variant = $this->getActiveVariant($item->id);

            $quantity = (int) $request->validated('qty');

            $this->validateStock($variant, $quantity);

            $cart->variants()->updateExistingPivot(
                $id,
                ['quantity' => $quantity]
            );

            return response()->json(
                $this->cartData($cart)
            );
        });
    }

    public function destroy(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $cart = $this->getCart($request);

            $cart = Cart::lockForUpdate()->findOrFail($cart->id);

            $deleted = $cart->variants()->detach($id);

            abort_unless($deleted > 0, 404);

            return response()->noContent();
        });
    }

    private function getCart(Request $request): Cart
    {
        return $request->user()
            ->cart()
            ->firstOrCreate([]);
    }

    private function getActiveVariant(int $id): Variant
    {
        return Variant::where('active', true)
            ->whereHas('product', function ($query) {
                $query->where('active', true)
                    ->whereHas('category', function ($category) {
                        $category->where('active', true);
                    });
            })
            ->findOrFail($id);
    }

    private function validateStock(Variant $variant, int $quantity): void
    {
        $inventory = Inventory::where(
            'variant_id',
            $variant->id
        )->lockForUpdate()->first();

        $available = $inventory?->available ?? 0;

        abort_if(
            $quantity > $available,
            409,
            'Stock insuficiente.'
        );
    }

    private function cartData(Cart $cart): array
    {
        $variants = $cart->variants()
            ->with([
                'product.images',
                'product.category',
                'inventory',
            ])
            ->orderBy('variants.id')
            ->get();

        $items = $variants->map(function ($variant) {

            $quantity = (int) $variant->pivot->quantity;

            $unitPriceCents = (int) round(
                (float) $variant->price * 100
            );

            $available = $variant->inventory?->available ?? 0;

            return [
                'id' => $variant->id,
                'variant_id' => $variant->id,
                'product_id' => $variant->product_id,
                'name' => $variant->product->name,
                'sku' => $variant->sku,
                'size' => $variant->size,
                'color' => $variant->color,
                'quantity' => $quantity,
                'unit_price' => $unitPriceCents / 100,
                'subtotal' => ($unitPriceCents * $quantity) / 100,
                'stock' => $available,
                'available' => $variant->active && $variant->product->active && $variant->product->category->active && $available >= $quantity,
                'images' => $variant->product->images,
            ];
        });

        return [
            'id' => $cart->id,
            'items' => $items,
            'totals' => [
                'items_count' => $items->sum('quantity'),
                'subtotal' => round($items->sum('subtotal'), 2),
                'total' => round($items->sum('subtotal'), 2),
                'currency' => 'MXN',
            ],
        ];
    }
}