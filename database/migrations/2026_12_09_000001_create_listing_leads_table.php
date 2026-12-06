<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // One row per WhatsApp / call tap on a listing's own contact buttons.
    // First-party and cookie-free: no IP, user, device or other personal data.
    public function up(): void
    {
        Schema::create('listing_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('method', 16);
            $table->string('referrer_path', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['listing_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_leads');
    }
};
