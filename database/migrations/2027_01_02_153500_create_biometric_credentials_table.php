<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biometric_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_name', 120);
            $table->string('credential_id', 512)->unique();
            $table->text('public_key_pem');
            $table->unsignedBigInteger('sign_count')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('known_faces') && ! Schema::hasColumn('known_faces', 'is_owner_login')) {
            Schema::table('known_faces', function (Blueprint $table) {
                $table->boolean('is_owner_login')->default(false)->after('notes');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_credentials');

        if (Schema::hasTable('known_faces') && Schema::hasColumn('known_faces', 'is_owner_login')) {
            Schema::table('known_faces', function (Blueprint $table) {
                $table->dropColumn('is_owner_login');
            });
        }
    }
};
