<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MfaCredential extends Model
{
    protected $fillable = [
        'user_id',
        'totp_secret_encrypted',
        'backup_codes_hashed',
        'enabled',
        'last_used_step',
    ];

    protected $hidden = [
        'totp_secret_encrypted',
        'backup_codes_hashed',
    ];

    protected function casts(): array
    {
        return [
            'totp_secret_encrypted' => 'encrypted',
            'backup_codes_hashed' => 'encrypted:array',
            'enabled' => 'boolean',
            'last_used_step' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}