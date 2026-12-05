<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listing_invites', function (Blueprint $table) {
            // Why an automatic invite could not be sent (it is not retried on its own).
            $table->text('send_error')->nullable()->after('sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('listing_invites', function (Blueprint $table) {
            $table->dropColumn('send_error');
        });
    }
};
