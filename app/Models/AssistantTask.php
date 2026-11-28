<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssistantTask extends Model
{
    protected $fillable = [
        'title',
        'description',
        'type',
        'status',
        'priority',
        'payload',
        'scheduled_at',
        'executed_at',
        'result_log',
        'requires_approval',
        'approved_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'scheduled_at' => 'datetime',
        'executed_at' => 'datetime',
        'approved_at' => 'datetime',
        'requires_approval' => 'boolean',
    ];

    public function notifications(): HasMany
    {
        return $this->hasMany(AssistantNotification::class, 'task_id');
    }
}
