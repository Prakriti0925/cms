<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->string('product_slug', 120)->unique();
            $table->string('license_key_fingerprint', 64)->index();
            $table->string('ownership_status', 32)->default('owned')->index();
            $table->string('update_entitlement_status', 32)->default('active')->index();
            $table->timestamp('update_expires_at')->nullable();
            $table->string('activation_status', 32)->default('active')->index();
            $table->json('token_payload')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('grace_until')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
