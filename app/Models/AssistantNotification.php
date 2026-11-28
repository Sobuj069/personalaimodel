<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistantNotification extends Model
{
    protected $fillable = [
        'title',
        'message',
        'level',
        'channel',
        'is_read',
        'task_id',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(AssistantTask::class, 'task_id');
    }
}
