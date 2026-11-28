<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dev_task_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->unique();
            $table->string('title');
            $table->string('client_name')->nullable();
            $table->string('client_url')->nullable();
            $table->string('task_type')->nullable();
            $table->string('priority', 30)->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->string('deadline_text')->nullable();
            $table->string('deadline_relative')->nullable();
            $table->string('assignee')->nullable();
            $table->string('portal_url')->nullable();
            $table->longText('description')->nullable();
            $table->json('comments')->nullable();
            $table->text('ai_solution_plan')->nullable();
            $table->boolean('notified_new')->default(false);
            $table->boolean('notified_urgent')->default(false);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dev_task_items');
    }
};
