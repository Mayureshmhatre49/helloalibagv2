<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dhokawade is next to Mandwa, not south of Nagaon where the original
 * coordinates put it. Only the original value is replaced, so a point an
 * admin has since set is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->move([18.5719, 72.8956], [18.7843, 72.8817]);
    }

    public function down(): void
    {
        $this->move([18.7843, 72.8817], [18.5719, 72.8956]);
    }

    private function move(array $from, array $to): void
    {
        DB::table('areas')->where('slug', 'dhokawade')
            ->whereBetween('latitude', [$from[0] - 0.0001, $from[0] + 0.0001])
            ->update(['latitude' => $to[0], 'longitude' => $to[1]]);
    }
};
