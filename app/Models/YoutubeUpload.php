<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YoutubeUpload extends Model
{
    protected $fillable = [
        'title',
        'description',
        'tags',
        'privacy_status',
        'video_source',
        'video_path',
        'drive_file_id',
        'youtube_video_id',
        'scheduled_at',
        'status',
        'error_message',
    ];

    protected $casts = [
        'tags' => 'array',
        'scheduled_at' => 'datetime',
    ];
}
