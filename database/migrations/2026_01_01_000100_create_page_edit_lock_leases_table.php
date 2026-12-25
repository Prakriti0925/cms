<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('page_edit_lock_leases')) {
            return;
        }

        Schema::create('page_edit_lock_leases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_edit_lock_id')->constrained('page_edit_locks')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['page_edit_lock_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_edit_lock_leases');
    }
};
