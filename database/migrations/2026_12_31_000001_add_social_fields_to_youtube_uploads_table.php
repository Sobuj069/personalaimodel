<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('youtube_uploads', function (Blueprint $table): void {
            $table->string('thumbnail_path')->nullable()->after('video_path');
            $table->longText('facebook_caption')->nullable()->after('description');
            $table->json('platforms')->nullable()->after('privacy_status');
            $table->string('facebook_video_id')->nullable()->after('youtube_video_id');
            $table->string('facebook_status', 30)->nullable()->after('status');
            $table->text('facebook_error_message')->nullable()->after('error_message');
        });
    }

    public function down(): void
    {
        Schema::table('youtube_uploads', function (Blueprint $table): void {
            $table->dropColumn([
                'thumbnail_path',
                'facebook_caption',
                'platforms',
                'facebook_video_id',
                'facebook_status',
                'facebook_error_message',
            ]);
        });
    }
};
