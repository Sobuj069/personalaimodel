<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_metric_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('platform', 20)->index(); // youtube, facebook
            $table->string('record_type', 20)->default('video')->index(); // channel, video, post
            $table->string('media_id', 100)->index();
            $table->string('title', 300)->nullable();
            $table->string('url', 500)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->date('recorded_date')->index();
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('reach')->default(0);
            $table->unsignedBigInteger('likes')->default(0);
            $table->unsignedBigInteger('reactions')->default(0);
            $table->unsignedBigInteger('comments')->default(0);
            $table->unsignedBigInteger('shares')->default(0);
            $table->unsignedBigInteger('subscribers')->default(0);
            $table->float('avg_watch_seconds')->nullable();
            $table->unsignedBigInteger('total_watch_seconds')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->float('completion_rate')->nullable();
            $table->string('drop_off_label', 180)->nullable();
            $table->json('retention_json')->nullable();
            $table->json('reactions_breakdown')->nullable();
            $table->json('raw_json')->nullable();
            $table->timestamps();

            $table->unique(['platform', 'record_type', 'media_id', 'recorded_date'], 'social_snap_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_metric_snapshots');
    }
};
