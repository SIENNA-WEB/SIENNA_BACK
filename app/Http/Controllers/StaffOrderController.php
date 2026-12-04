<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeliverOrderRequest;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Notifications\OrderStatusNotification;

class StaffOrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::whereIn('status', [
            Order::PAID,
            Order::READY_FOR_PICKUP,
        ])
            ->with([
                'user',
                'variants.product',
            ])
            ->oldest('ordered_at')
            ->paginate(15);

        return response()->json([
            'items' => $orders->getCollection()
                ->map(fn($order) => $this->orderData($order)),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function ready(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $order = Order::lockForUpdate()->findOrFail($id);

            Gate::authorize('manage', $order);

            $this->validatePayment($order);

            if ($order->status === Order::READY_FOR_PICKUP) {
                return response()->json(
                    $this->orderData($order)
                );
            }

            abort_unless(
                $order->status === Order::PAID,
                409,
                'El pedido debe estar pagado.'
            );

            $this->changeStatus(
                $order,
                $request->user()->id,
                Order::READY_FOR_PICKUP
            );

            $order->user->notify(
                new OrderStatusNotification(
                    $order->order_ref,
                    Order::READY_FOR_PICKUP,
                    (string) $order->total
                )
            );

            return response()->json(
                $this->orderData($order)
            );
        }, 3);
    }

    public function delivered(
        DeliverOrderRequest $request,
        int $id
    ) {
        return DB::transaction(function () use ($request, $id) {

            $order = Order::lockForUpdate()->findOrFail($id);

            Gate::authorize('manage', $order);

            $this->validatePayment($order);

            abort_unless(
                hash_equals(
                    $order->order_ref,
                    $request->validated('pickup_code')
                ),
                422,
                'Folio de recolección incorrecto.'
            );

            if ($order->status === Order::DELIVERED) {
                return response()->json(
                    $this->orderData($order)
                );
            }

            abort_unless(
                $order->status === Order::READY_FOR_PICKUP,
                409,
                'El pedido no está listo para recolección.'
            );

            $this->changeStatus(
                $order,
                $request->user()->id,
                Order::DELIVERED
            );

            return response()->json(
                $this->orderData($order)
            );
        }, 3);
    }

    private function validatePayment(Order $order): void
    {
        $confirmedAmount = $order->payments()
            ->where('status', 'confirmed')
            ->sum('amount');

        abort_unless(
            $order->payments()
                ->where('status', 'confirmed')
                ->exists()
                && round((float) $confirmedAmount * 100)
                >= round((float) $order->total * 100),
            409,
            'El pedido no tiene el pago confirmado.'
        );
    }

    private function changeStatus(
        Order $order,
        int $userId,
        string $status
    ): void {
        $order->update([
            'status' => $status,
        ]);

        $order->statusHistories()->create([
            'user_id' => $userId,
            'status' => $status,
            'change_origin' => 'staff',
            'recorded_at' => now(),
        ]);
    }

    private function orderData(Order $order): array
    {
        $order->loadMissing([
            'user',
            'variants.product',
        ]);

        return [
            'id' => $order->id,
            'order_ref' => $order->order_ref,
            'status' => $order->status,
            'total' => (float) $order->total,
            'currency' => $order->currency,
            'ordered_at' => $order->ordered_at,

            'customer' => [
                'id' => $order->user->id,
                'name' => $order->user->name,
                'last_name' => $order->user->last_name,
                'second_last_name' => $order->user->second_last_name,
            ],

            'items' => $order->variants->map(
                function ($variant) {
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
                }
            )->values(),
        ];
    }
}
