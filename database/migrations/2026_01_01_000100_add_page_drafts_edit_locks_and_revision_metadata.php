<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->json('draft')->nullable()->after('document');
            $table->unsignedInteger('draft_version')->default(0)->after('draft');
            $table->timestamp('draft_saved_at')->nullable()->after('draft_version');
            $table->unsignedBigInteger('draft_saved_by')->nullable()->index()->after('draft_saved_at');
        });

        Schema::table('page_revisions', function (Blueprint $table) {
            $table->json('metadata')->nullable()->after('title');
            $table->boolean('is_published')->default(false)->index()->after('is_autosave');
        });

        Schema::create('page_edit_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->unique()->constrained('pages')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('token', 64);
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_edit_locks');

        Schema::table('page_revisions', function (Blueprint $table) {
            $table->dropColumn(['metadata', 'is_published']);
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['draft', 'draft_version', 'draft_saved_at', 'draft_saved_by']);
        });
    }
};
