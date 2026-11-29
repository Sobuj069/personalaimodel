<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assistant_memories', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('category', 40)->default('general')->index();
            $table->longText('content');
            $table->boolean('is_pinned')->default(false)->index();
            $table->timestamp('last_recalled_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assistant_memories');
    }
};
