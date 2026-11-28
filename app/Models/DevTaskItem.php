<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DevTaskItem extends Model
{
    protected $fillable = [
        'external_id',
        'title',
        'client_name',
        'client_url',
        'task_type',
        'priority',
        'status',
        'deadline_text',
        'deadline_relative',
        'assignee',
        'portal_url',
        'description',
        'comments',
        'ai_solution_plan',
        'notified_new',
        'notified_urgent',
        'last_synced_at',
    ];

    protected $casts = [
        'comments' => 'array',
        'notified_new' => 'boolean',
        'notified_urgent' => 'boolean',
        'last_synced_at' => 'datetime',
    ];
}
