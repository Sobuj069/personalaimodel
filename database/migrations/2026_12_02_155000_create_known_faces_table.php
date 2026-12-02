<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('known_faces', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('relation', 80)->nullable();
            $table->text('notes')->nullable();
            $table->json('descriptor');
            $table->longText('avatar_base64')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('known_faces');
    }
};
