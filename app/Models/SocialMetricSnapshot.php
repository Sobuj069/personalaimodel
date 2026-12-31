<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialMetricSnapshot extends Model
{
    protected $fillable = [
        'platform',
        'record_type',
        'media_id',
        'title',
        'url',
        'published_at',
        'recorded_date',
        'views',
        'reach',
        'likes',
        'reactions',
        'comments',
        'shares',
        'subscribers',
        'avg_watch_seconds',
        'total_watch_seconds',
        'duration_seconds',
        'completion_rate',
        'drop_off_label',
        'retention_json',
        'reactions_breakdown',
        'raw_json',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'recorded_date' => 'date:Y-m-d',
        'avg_watch_seconds' => 'float',
        'completion_rate' => 'float',
        'retention_json' => 'array',
        'reactions_breakdown' => 'array',
        'raw_json' => 'array',
    ];
}
