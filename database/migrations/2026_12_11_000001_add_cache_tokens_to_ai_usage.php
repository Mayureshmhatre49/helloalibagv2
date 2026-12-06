<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Record cached input separately, so it is priced at its real rate. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_usage', function (Blueprint $table) {
            $table->unsignedInteger('cache_write_tokens')->default(0)->after('input_tokens');
            $table->unsignedInteger('cache_read_tokens')->default(0)->after('cache_write_tokens');
        });
    }

    public function down(): void
    {
        Schema::table('ai_usage', function (Blueprint $table) {
            $table->dropColumn(['cache_write_tokens', 'cache_read_tokens']);
        });
    }
};
