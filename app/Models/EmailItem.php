<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailItem extends Model
{
    protected $fillable = [
        'gmail_message_id',
        'thread_id',
        'from_email',
        'from_name',
        'subject',
        'snippet',
        'body',
        'ai_summary',
        'ai_draft_reply',
        'status',
        'received_at',
    ];

    protected $casts = [
        'received_at' => 'datetime',
    ];
}
