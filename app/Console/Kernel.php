<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('sitemap:generate')->dailyAt('02:00');
        // Deletes "Ask AI" chats older than AI_SITE_ASSISTANT_KEEP_DAYS.
        $schedule->command('model:prune', ['--model' => [\App\Models\AiChat::class]])->dailyAt('03:30');
        $schedule->command('classifieds:expire')->dailyAt('03:00');

        // Backfill coordinates for listings submitted since the last run, so new
        // listings get a real map pin instead of the area-centroid fallback.
        // Only touches listings missing lat/lng — owner-pinned locations are safe.
        $schedule->command('listings:geocode')->dailyAt('04:00')->withoutOverlapping();

        // Replies to "claim your listing" invites: take down listings whose
        // owners ask to be removed, alert admins about everything else.
        $schedule->command('listings:process-replies')->everyTenMinutes()->withoutOverlapping();

        // Invite every new team-added listing (with a business email) to claim
        // its page, within the daily limit. Runs a few minutes after the
        // replies job so the two don't overlap.
        $schedule->command('listings:send-invites')->cron('5,15,25,35,45,55 * * * *')->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
