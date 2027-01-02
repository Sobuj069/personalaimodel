<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brain_sources', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('category', 40)->default('general')->index();
            $table->string('source_type', 20)->default('text')->index(); // text | file | url
            $table->string('origin_ref', 500)->nullable();
            $table->longText('raw_content');
            $table->unsignedInteger('char_count')->default(0);
            $table->unsignedInteger('chunk_count')->default(0);
            $table->timestamp('last_queried_at')->nullable();
            $table->timestamps();
        });

        Schema::create('brain_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brain_source_id')->constrained('brain_sources')->cascadeOnDelete();
            $table->unsignedInteger('chunk_index')->default(0);
            $table->text('content');
            $table->text('keywords')->nullable();
            $table->unsignedInteger('char_count')->default(0);
            $table->timestamps();

            $table->index(['brain_source_id', 'chunk_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brain_chunks');
        Schema::dropIfExists('brain_sources');
    }
};
