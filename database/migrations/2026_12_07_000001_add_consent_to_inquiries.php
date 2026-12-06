<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Record that the sender agreed to their details going to the business, when,
// and which version of the privacy policy was live (DPDP Act consent record).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->timestamp('consented_at')->nullable()->after('guests');
            $table->string('consent_version', 20)->nullable()->after('consented_at');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropColumn(['consented_at', 'consent_version']);
        });
    }
};
