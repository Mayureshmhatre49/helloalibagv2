<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Zirad (Jhirad on OpenStreetMap) lies just east of Awas on the Alibag-Revas
 * road; the original point was about 5.6 km south-west of the village. Only
 * the original value is replaced, so a point an admin has since set is kept.
 */
return new class extends Migration
{
    private const array OLD = [18.7036, 72.8606];
    private const array NEW = [18.7538, 72.8891];

    public function up(): void
    {
        $this->move(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->move(self::NEW, self::OLD);
    }

    private function move(array $from, array $to): void
    {
        DB::table('areas')->where('slug', 'zirad')
            ->whereBetween('latitude', [$from[0] - 0.0001, $from[0] + 0.0001])
            ->update(['latitude' => $to[0], 'longitude' => $to[1]]);
    }
};
