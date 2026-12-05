<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Services\ListingInviteService;
use Illuminate\Console\Command;
use RuntimeException;

class SendListingInvites extends Command
{
    protected $signature = 'listings:send-invites
        {listing? : Slug of one listing to invite now (otherwise: every eligible listing)}
        {--email= : Address to use for that one listing instead of its email field}
        {--dry-run : List who would get an invite, send nothing}';

    protected $description = 'Email "claim your listing" invites from listings@ to team-added listings that have not had one';

    public function handle(ListingInviteService $invites): int
    {
        if ($slug = $this->argument('listing')) {
            $listing = Listing::where('slug', $slug)->firstOrFail();
            $email = $this->option('email') ?: $listing->email;
            if (! $email) {
                $this->error('This listing has no email; pass --email.');
                return self::FAILURE;
            }
            if ($this->option('dry-run')) {
                $this->line("Would send to {$email}: " . ($invites->blockedReason($listing) ?? 'ok'));
                return self::SUCCESS;
            }
            try {
                $invite = $invites->send($listing, $email);
            } catch (RuntimeException $e) {
                $this->error($e->getMessage());
                return self::FAILURE;
            }
            $this->info("Sent to {$invite->email} (ref {$invite->ref}).");
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            foreach ($invites->autoEligible()->get() as $listing) {
                $this->line("{$listing->slug} → {$listing->email}");
            }
            $this->line('Sent today: ' . $invites->sentToday() . ' / ' . config('listing_invites.daily_limit'));
            return self::SUCCESS;
        }

        $result = $invites->sendPending();
        foreach ($result['sent'] as $line) {
            $this->line("sent: {$line}");
        }
        foreach ($result['failed'] as $line) {
            $this->warn("failed: {$line}");
        }
        $this->info(sprintf('Done. Sent: %d, failed: %d, left for tomorrow: %d.',
            count($result['sent']), count($result['failed']), $result['skipped']));

        return self::SUCCESS;
    }
}
