<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location', 32)->index();
            $table->string('scope', 32)->default('global')->index();
            $table->unsignedBigInteger('target_id')->nullable()->index();
            $table->string('slug_pattern')->nullable()->index();
            $table->string('theme_slug', 120)->nullable()->index();
            $table->json('document')->nullable();
            $table->integer('priority')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('block_presets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 120)->unique();
            $table->string('block_type', 64)->index();
            $table->unsignedSmallInteger('schema_version')->default(1);
            $table->json('data')->nullable();
            $table->string('sync_mode', 16)->default('detached')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('form_key', 120)->index();
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->json('payload');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('block_presets');
        Schema::dropIfExists('template_assignments');
    }
};
