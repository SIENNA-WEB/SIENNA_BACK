<?php

namespace App\Policies;

use App\Models\Favorite;
use App\Models\User;

class FavoritePolicy
{
    public function delete(User $user, Favorite $favorite): bool
    {
        return $user->active
            && $user->role?->name === 'customer'
            && (int) $favorite->user_id === (int) $user->id;
    }
}