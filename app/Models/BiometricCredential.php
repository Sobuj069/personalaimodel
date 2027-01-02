<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiometricCredential extends Model
{
    protected $fillable = [
        'user_id',
        'device_name',
        'credential_id',
        'public_key_pem',
        'sign_count',
        'last_used_at',
    ];

    protected $hidden = [
        'public_key_pem',
    ];

    protected function casts(): array
    {
        return [
            'sign_count' => 'integer',
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
