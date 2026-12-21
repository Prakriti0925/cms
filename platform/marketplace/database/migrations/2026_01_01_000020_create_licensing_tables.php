<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_assets', function (Blueprint $table) {
            $table->string('signing_kid', 64)->nullable()->after('sha256_checksum');
            $table->text('ed25519_sig')->nullable()->after('signing_kid');
            $table->string('min_cms_version', 32)->default('1.0.0')->after('ed25519_sig');
        });

        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->string('license_id', 64)->unique();
            $table->string('license_key', 128)->unique();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('ownership_status', 32)->default('owned')->index();
            $table->string('update_entitlement_status', 32)->default('active')->index();
            $table->timestamp('update_expires_at')->nullable();
            $table->unsignedSmallInteger('seat_limit')->default(1);
            $table->unsignedSmallInteger('grace_days')->default(21);
            $table->timestamps();
        });

        Schema::create('license_activations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained('licenses')->cascadeOnDelete();
            $table->string('domain', 255);
            $table->string('instance_uuid', 128);
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();

            $table->unique(['license_id', 'domain', 'instance_uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_activations');
        Schema::dropIfExists('licenses');

        Schema::table('product_assets', function (Blueprint $table) {
            $table->dropColumn(['signing_kid', 'ed25519_sig', 'min_cms_version']);
        });
    }
};
