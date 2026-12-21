<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extensions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name');
            $table->string('type', 32)->index();
            $table->string('version', 32);
            $table->string('previous_version', 32)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->json('manifest');
            $table->foreignId('installed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('installed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('preview_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->string('nonce', 64);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('extension_slug', 120)->nullable()->index();
            $table->string('mode', 16)->default('demo');
            $table->string('viewport', 16)->default('desktop');
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('preview_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preview_session_id')->constrained('preview_sessions')->cascadeOnDelete();
            $table->json('theme_tokens')->nullable();
            $table->json('fixture_payload')->nullable();
            $table->json('overrides')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preview_configurations');
        Schema::dropIfExists('preview_sessions');
        Schema::dropIfExists('extensions');
    }
};
