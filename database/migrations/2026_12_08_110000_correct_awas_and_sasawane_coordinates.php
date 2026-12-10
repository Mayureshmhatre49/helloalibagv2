<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Awas and Sasawane lie between Mandwa and Kihim; the original points were too
 * far south. Village positions are from OpenStreetMap. Only the original value
 * is replaced, so a point an admin has since set is kept.
 */
return new class extends Migration
{
    private const array MOVES = [
        'awas' => [[18.6883, 72.8628], [18.7682, 72.8708]],
        'sasawane' => [[18.7547, 72.8639], [18.7853, 72.8660]],
    ];

    public function up(): void
    {
        foreach (self::MOVES as $slug => [$old, $new]) {
            $this->move($slug, $old, $new);
        }
    }

    public function down(): void
    {
        foreach (self::MOVES as $slug => [$old, $new]) {
            $this->move($slug, $new, $old);
        }
    }

    private function move(string $slug, array $from, array $to): void
    {
        DB::table('areas')->where('slug', $slug)
            ->whereBetween('latitude', [$from[0] - 0.0001, $from[0] + 0.0001])
            ->update(['latitude' => $to[0], 'longitude' => $to[1]]);
    }
};
