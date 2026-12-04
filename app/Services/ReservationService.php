<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\PurchaseAttempt;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function releaseExpired(): int
    {
        $attemptIds = PurchaseAttempt::where(
            'status',
            Order::PENDING_PAYMENT
        )
            ->where('expires_at', '<=', now())
            ->pluck('id');

        $released = 0;

        foreach ($attemptIds as $id) {

            $released += DB::transaction(function () use ($id) {

                $attempt = PurchaseAttempt::lockForUpdate()
                    ->find($id);

                if (
                    !$attempt ||
                    $attempt->status !== Order::PENDING_PAYMENT ||
                    $attempt->expires_at->isFuture()
                ) {
                    return 0;
                }

                $order = $attempt->order()
                    ->lockForUpdate()
                    ->first();

                if (
                    !$order ||
                    $order->status !== Order::PENDING_PAYMENT
                ) {
                    return 0;
                }

                $reservations = $attempt->reservations()
                    ->where('status', 'active')
                    ->orderBy('variant_id')
                    ->lockForUpdate()
                    ->get();

                foreach ($reservations as $reservation) {

                    $inventory = Inventory::where(
                        'variant_id',
                        $reservation->variant_id
                    )->lockForUpdate()->firstOrFail();

                    if ($inventory->reserved < $reservation->quantity) {
                        throw new \RuntimeException(
                            'Inventario reservado inconsistente.'
                        );
                    }

                    $inventory->decrement(
                        'reserved',
                        $reservation->quantity
                    );

                    $reservation->update([
                        'status' => 'expired',
                    ]);
                }

                $attempt->update([
                    'status' => 'cancelado',
                ]);

                $order->update([
                    'status' => 'cancelado',
                ]);

                $order->statusHistories()->create([
                    'user_id' => null,
                    'status' => 'cancelado',
                    'change_origin' => 'system',
                    'recorded_at' => now(),
                ]);

                return $reservations->count();

            }, 3);
        }

        return $released;
    }
}