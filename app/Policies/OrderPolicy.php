<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->active
            && $user->role?->name === 'customer'
            && (int) $order->user_id === (int) $user->id;
    }

    public function manage(User $user, Order $order): bool
    {
        return $user->active
            && $user->role?->name === 'employee';
    }
}