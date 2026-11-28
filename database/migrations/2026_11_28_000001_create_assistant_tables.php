<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->default('default')->index();
            $table->string('role', 20); // user, assistant, tool
            $table->longText('content');
            $table->json('tool_calls')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('assistant_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 40)->default('general')->index(); // general, email_check, email_reply, youtube_upload, reminder
            $table->string('status', 30)->default('pending')->index(); // pending, scheduled, awaiting_approval, running, completed, failed, cancelled
            $table->string('priority', 20)->default('normal'); // low, normal, high
            $table->json('payload')->nullable();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('executed_at')->nullable();
            $table->longText('result_log')->nullable();
            $table->boolean('requires_approval')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('assistant_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('message');
            $table->string('level', 25)->default('info'); // info, success, warning, action_required
            $table->string('channel', 25)->default('web'); // web, telegram
            $table->boolean('is_read')->default(false)->index();
            $table->foreignId('task_id')->nullable()->constrained('assistant_tasks')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('email_items', function (Blueprint $table) {
            $table->id();
            $table->string('gmail_message_id')->nullable()->unique();
            $table->string('thread_id')->nullable();
            $table->string('from_email');
            $table->string('from_name')->nullable();
            $table->string('subject');
            $table->text('snippet')->nullable();
            $table->longText('body')->nullable();
            $table->text('ai_summary')->nullable();
            $table->longText('ai_draft_reply')->nullable();
            $table->string('status', 30)->default('unread')->index(); // unread, summarized, draft_ready, replied, ignored
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        Schema::create('youtube_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->longText('description')->nullable();
            $table->json('tags')->nullable();
            $table->string('privacy_status', 20)->default('private'); // private, unlisted, public
            $table->string('video_source', 20)->default('local'); // local, google_drive
            $table->string('video_path')->nullable();
            $table->string('drive_file_id')->nullable();
            $table->string('youtube_video_id')->nullable();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->string('status', 30)->default('draft')->index(); // draft, scheduled, uploading, uploaded, failed
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_uploads');
        Schema::dropIfExists('email_items');
        Schema::dropIfExists('assistant_notifications');
        Schema::dropIfExists('assistant_tasks');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('assistant_settings');
    }
};
