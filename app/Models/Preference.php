<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Preference extends Model
{

    protected $fillable = [
        'preferred_size',
        'preferred_color',
        'preferred_category',
        'user_id',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

}