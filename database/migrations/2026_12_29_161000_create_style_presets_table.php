<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('style_presets', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('description', 160)->default('');
            $table->string('category', 40)->default('Cards');
            $table->string('scope', 20)->default('local');
            $table->string('visibility', 20)->default('personal'); // personal | shared
            $table->string('preview_bg', 80)->default('#f8fafc');
            $table->string('preview_fg', 80)->default('#0f172a');
            $table->json('style');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['visibility', 'created_by']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('style_presets');
    }
};
