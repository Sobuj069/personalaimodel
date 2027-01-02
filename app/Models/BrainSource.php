<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BrainSource extends Model
{
    public const CATEGORIES = [
        'general',
        'research',
        'business',
        'project',
        'document',
        'web',
        'dataset',
    ];

    protected $fillable = [
        'title',
        'category',
        'source_type',
        'origin_ref',
        'raw_content',
        'char_count',
        'chunk_count',
        'last_queried_at',
    ];

    protected function casts(): array
    {
        return [
            'char_count' => 'integer',
            'chunk_count' => 'integer',
            'last_queried_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<BrainChunk, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(BrainChunk::class)->orderBy('chunk_index');
    }
}
