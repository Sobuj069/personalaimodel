<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnownFace extends Model
{
    protected $fillable = [
        'name',
        'relation',
        'notes',
        'descriptor',
        'avatar_base64',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'descriptor' => 'array',
            'last_seen_at' => 'datetime',
        ];
    }
}
