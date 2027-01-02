<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrainChunk extends Model
{
    protected $fillable = [
        'brain_source_id',
        'chunk_index',
        'content',
        'keywords',
        'char_count',
    ];

    protected function casts(): array
    {
        return [
            'chunk_index' => 'integer',
            'char_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BrainSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(BrainSource::class, 'brain_source_id');
    }
}
