<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function prepare(
        Request $request,
        OrderService $service
    ) {
        $order = $service->prepare($request->user());

        return response()->json(
            $this->orderData($order),
            $order->wasRecentlyCreated ? 201 : 200
        );
    }

    public function status(Request $request, string $ref)
    {
        $order = Order::where('order_ref', $ref)
            ->firstOrFail();

        Gate::authorize('view', $order);

        return response()->json([
            'order_ref' => $order->order_ref,
            'status' => $order->status,
            'total' => (float) $order->total,
            'currency' => $order->currency,
        ]);
    }

    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->with(['variants.product', 'purchaseAttempt'])
            ->latest('ordered_at')
            ->paginate(15);

        return response()->json([
            'items' => $orders->getCollection()
                ->map(fn ($order) => $this->orderData($order)),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Request $request, int $id)
    {
        $order = Order::with([
            'variants.product',
            'purchaseAttempt',
        ])->findOrFail($id);

        Gate::authorize('view', $order);

        return response()->json(
            $this->orderData($order)
        );
    }

    private function orderData(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_ref' => $order->order_ref,
            'status' => $order->status,
            'total' => (float) $order->total,
            'currency' => $order->currency,
            'ordered_at' => $order->ordered_at,
            'expires_at' => $order->purchaseAttempt?->expires_at,
            'items' => $order->variants->map(function ($variant) {
                return [
                    'variant_id' => $variant->id,
                    'product_id' => $variant->product_id,
                    'name' => $variant->product->name,
                    'sku' => $variant->sku,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'quantity' => $variant->pivot->quantity,
                    'unit_price' => (float) $variant->pivot->unit_price,
                    'subtotal' => (float) $variant->pivot->subtotal,
                ];
            })->values(),
        ];
    }
}