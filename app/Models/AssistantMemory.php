<?php

namespace App\Models;

use Database\Factories\AssistantMemoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssistantMemory extends Model
{
    /** @use HasFactory<AssistantMemoryFactory> */
    use HasFactory;

    public const CATEGORIES = [
        'general',
        'preference',
        'project',
        'client',
        'credential_note',
    ];

    protected $fillable = [
        'title',
        'category',
        'content',
        'is_pinned',
        'last_recalled_at',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'last_recalled_at' => 'datetime',
        ];
    }
}
