<?php

namespace App\Console\Commands;

use App\Services\ListingInbox\ImapInboxReader;
use App\Services\ListingInbox\InboxReader;
use App\Services\ListingInbox\ReplyProcessor;
use Illuminate\Console\Command;

class ProcessListingReplies extends Command
{
    protected $signature = 'listings:process-replies';

    protected $description = 'Read replies to claim invites in the listings@ inbox and take down listings whose owners ask to be removed';

    public function handle(ReplyProcessor $processor): int
    {
        $config = config('listing_invites.imap');
        if (blank($config['password'])) {
            $this->warn('listings@ mailbox not configured (MAIL_LISTINGS_PASSWORD); nothing to do.');
            return self::SUCCESS;
        }

        $reader = app()->bound(InboxReader::class)
            ? app(InboxReader::class)
            : new ImapInboxReader($config['host'], $config['port'], $config['username'], $config['password']);

        $counts = ['removed' => 0, 'review' => 0];
        foreach ($reader->recent($config['days']) as $email) {
            if ($action = $processor->process($email)) {
                $counts[$action]++;
                $this->line("{$action}: {$email->from} — {$email->subject}");
            }
        }

        $this->info("Done. Removed: {$counts['removed']}, for review: {$counts['review']}.");

        return self::SUCCESS;
    }
}
