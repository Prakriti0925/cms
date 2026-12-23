<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->boolean('hide_header')->default(false)->after('schema_version');
            $table->boolean('hide_footer')->default(false)->after('hide_header');
            $table->boolean('hide_announcement_bar')->default(false)->after('hide_footer');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropColumn(['hide_header', 'hide_footer', 'hide_announcement_bar']);
        });
    }
};
