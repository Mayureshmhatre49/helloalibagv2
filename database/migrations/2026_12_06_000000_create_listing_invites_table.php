<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One "claim your listing" email sent to a business we listed ourselves.
        Schema::create('listing_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('token', 64)->unique();   // secret: removal link + reply matching
            $table->string('ref', 12)->unique();     // short code shown in the subject
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('removal_requested_at')->nullable();
            $table->string('removal_source', 20)->nullable(); // link | reply
            $table->text('removal_note')->nullable();
            $table->timestamps();
        });

        // Every reply read from the listings@ inbox, so each is handled once.
        Schema::create('inbound_listing_emails', function (Blueprint $table) {
            $table->id();
            $table->string('message_id')->unique();
            $table->foreignId('listing_invite_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_email');
            $table->string('subject')->nullable();
            $table->string('action', 20); // removed | review
            $table->text('excerpt')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbound_listing_emails');
        Schema::dropIfExists('listing_invites');
    }
};
