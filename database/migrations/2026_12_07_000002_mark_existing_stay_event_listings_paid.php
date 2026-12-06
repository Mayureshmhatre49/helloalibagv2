<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Stay and Events became paid categories on 2026-12-07 (Real Estate already was).
// Listings already approved in them before that date keep running: record them as
// settled so they stay live and in the public API.
return new class extends Migration
{
    private const NOTE = 'Approved before Stay/Events became paid (2026-12-07)';

    public function up(): void
    {
        $categoryIds = DB::table('categories')->whereIn('slug', ['stay', 'events'])->pluck('id');

        DB::table('listings')
            ->whereIn('category_id', $categoryIds)
            ->where('status', 'approved')
            ->whereNull('payment_received_at')
            ->update(['payment_received_at' => now(), 'payment_note' => self::NOTE]);
    }

    public function down(): void
    {
        DB::table('listings')->where('payment_note', self::NOTE)
            ->update(['payment_received_at' => null, 'payment_note' => null]);
    }
};
