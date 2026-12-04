<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class AdminPaymentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => 'sometimes|string|max:50',
            'search' => 'sometimes|string|max:150',
            'from' => 'sometimes|date_format:Y-m-d',
            'to' => 'sometimes|date_format:Y-m-d|after_or_equal:from',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        $query = Payment::with('order.user');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where(
                    'provider_reference',
                    'like',
                    "%{$search}%"
                )->orWhereHas('order', function ($order) use ($search) {
                    $order->where('order_ref', $search);
                });
            });
        }

        if (isset($filters['from'])) {
            $query->whereDate(
                'transaction_date',
                '>=',
                $filters['from']
            );
        }

        if (isset($filters['to'])) {
            $query->whereDate(
                'transaction_date',
                '<=',
                $filters['to']
            );
        }

        $payments = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'items' => $payments->getCollection()
                ->map(fn ($payment) => $this->paymentData($payment)),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function show(int $id)
    {
        $payment = Payment::with('order.user')
            ->findOrFail($id);

        return response()->json(
            $this->paymentData($payment)
        );
    }

    private function paymentData(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'provider' => 'Shopify',
            'provider_reference' => $payment->provider_reference,
            'amount' => (float) $payment->amount,
            'currency' => $payment->order?->currency ?? 'MXN',
            'status' => $payment->status,
            'transaction_date' => $payment->transaction_date,
            'order_id' => $payment->order_id,
            'order_ref' => $payment->order?->order_ref,
            'order_status' => $payment->order?->status,
            'customer' => $payment->order?->user ? [
                'id' => $payment->order->user->id,
                'name' => $payment->order->user->name,
                'last_name' => $payment->order->user->last_name,
                'email' => $payment->order->user->email,
            ] : null,
        ];
    }
}