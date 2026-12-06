<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Event enquiries can be for hundreds of guests; a tiny integer stops at 255.
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE inquiries MODIFY guests SMALLINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE inquiries MODIFY guests TINYINT UNSIGNED NULL');
        }
    }
};
