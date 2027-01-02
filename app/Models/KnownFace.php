<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnownFace extends Model
{
    protected $fillable = [
        'name',
        'relation',
        'notes',
        'is_owner_login',
        'descriptor',
        'avatar_base64',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'is_owner_login' => 'boolean',
            'descriptor' => 'array',
            'last_seen_at' => 'datetime',
        ];
    }
}
