<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YoutubeUpload extends Model
{
    protected $fillable = [
        'title',
        'description',
        'facebook_caption',
        'tags',
        'privacy_status',
        'platforms',
        'video_source',
        'video_path',
        'thumbnail_path',
        'drive_file_id',
        'youtube_video_id',
        'facebook_video_id',
        'scheduled_at',
        'status',
        'facebook_status',
        'error_message',
        'facebook_error_message',
    ];

    protected $casts = [
        'tags' => 'array',
        'platforms' => 'array',
        'scheduled_at' => 'datetime',
    ];

    /**
     * @return array<int, string>
     */
    public function targetPlatforms(): array
    {
        $list = $this->platforms;
        if (! is_array($list) || empty($list)) {
            return ['youtube'];
        }

        return array_values(array_intersect($list, ['youtube', 'facebook']));
    }
}
