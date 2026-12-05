<?php

namespace App\Services;

use App\Mail\ListingClaimInvite;
use App\Mail\ListingInboxAlert;
use App\Mail\ListingRemovedConfirmation;
use App\Mail\ListingRestoredConfirmation;
use App\Models\InboundListingEmail;
use App\Models\Listing;
use App\Models\ListingInvite;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Invites a business we listed ourselves to claim its page, and takes the
 * page down when the business asks (removal link or email reply).
 * "Take down" hides the listing (status rejected); nothing is deleted, so an
 * admin can restore it by approving it again.
 */
class ListingInviteService
{
    public const REMOVAL_REASON = "Removed at the business's request";

    public static function sendingEnabled(): bool
    {
        return filled(config('listing_invites.mailer'));
    }

    /** Why an invite can't be sent for this listing right now, or null if it can. */
    public function blockedReason(Listing $listing): ?string
    {
        return match (true) {
            ! self::sendingEnabled()       => 'The listings@ mailbox is not set up on the server yet.',
            ! $listing->isClaimable()      => 'Only approved, unclaimed listings added by the team can be sent an invite.',
            $listing->invites()->whereNotNull('sent_at')->exists() => 'An invite has already been sent for this listing.',
            default                        => null,
        };
    }

    /** Send now, by hand. A failed attempt leaves no record, so it can be retried. */
    public function send(Listing $listing, string $email, ?User $admin = null): ListingInvite
    {
        if ($reason = $this->blockedReason($listing)) {
            throw new RuntimeException($reason);
        }

        $listing->invites()->whereNull('sent_at')->delete(); // earlier failed automatic attempt
        $invite = $listing->invites()->create(['email' => strtolower(trim($email)), 'sent_by' => $admin?->id]);

        try {
            $this->deliver($invite);
        } catch (\Throwable $e) {
            $invite->delete();
            throw new RuntimeException('The email could not be sent: ' . $e->getMessage(), 0, $e);
        }

        return $invite;
    }

    /**
     * Listings that get an invite automatically: live, unclaimed, added by
     * the team, with a business email, never invited (or attempted) before.
     */
    public function autoEligible()
    {
        return Listing::query()
            ->where('status', 'approved')
            ->where('is_verified', false)
            ->whereNotNull('email')->where('email', '!=', '')
            ->whereDoesntHave('invites')
            ->whereHas('creator.role', fn ($q) => $q->where('slug', 'admin'))
            ->orderBy('approved_at');
    }

    public function sentToday(): int
    {
        return ListingInvite::where('sent_at', '>=', now()->startOfDay())->count();
    }

    /**
     * Send invites to eligible listings, within today's limit. A failed send
     * is recorded on the invite (send_error) and not retried automatically;
     * an admin can retry from the listing page.
     *
     * @return array{sent: string[], failed: string[], skipped: int}
     */
    public function sendPending(): array
    {
        $result = ['sent' => [], 'failed' => [], 'skipped' => 0];
        if (! config('listing_invites.auto_send') || ! self::sendingEnabled()) {
            return $result;
        }

        $room = max(0, config('listing_invites.daily_limit') - $this->sentToday());
        $listings = $this->autoEligible()->get();
        $result['skipped'] = max(0, $listings->count() - $room);

        foreach ($listings->take($room) as $listing) {
            if (! $listing->isClaimable() || ! filter_var($listing->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $invite = $listing->invites()->create(['email' => strtolower(trim($listing->email))]);

            try {
                $this->deliver($invite);
                $result['sent'][] = "{$listing->slug} → {$invite->email}";
            } catch (\Throwable $e) {
                $invite->update(['send_error' => mb_substr($e->getMessage(), 0, 1000)]);
                $result['failed'][] = "{$listing->slug}: {$e->getMessage()}";
                Log::warning("Automatic claim invite for {$listing->slug} failed: " . $e->getMessage());
            }
        }

        return $result;
    }

    private function deliver(ListingInvite $invite): void
    {
        Mail::mailer(config('listing_invites.mailer'))->to($invite->email)->send(new ListingClaimInvite($invite));
        $invite->update(['sent_at' => now(), 'send_error' => null]);
    }

    /**
     * Hide the listing. Returns false if this invite already led to a removal.
     * $source is "link" or "reply".
     */
    public function takeDown(ListingInvite $invite, string $source, ?string $note = null): bool
    {
        $done = DB::transaction(function () use ($invite, $source, $note) {
            $invite = ListingInvite::lockForUpdate()->find($invite->id);
            if (! $invite || $invite->removal_requested_at) {
                return false;
            }

            $invite->update([
                'removal_requested_at' => now(),
                'removal_source'       => $source,
                'removal_note'         => $note ? mb_substr($note, 0, 2000) : null,
            ]);

            $listing = $invite->listing;
            if ($listing->status === 'approved') {
                $listing->forceFill([
                    'status'           => 'rejected',
                    'rejection_reason' => self::REMOVAL_REASON . " ({$source}, invite {$invite->ref})",
                    'rejected_at'      => now(),
                    'is_featured'      => false,
                ])->save();
            }

            return true;
        });

        if ($done) {
            $invite->refresh();
            $this->safely(fn () => Mail::mailer(config('listing_invites.mailer') ?: config('mail.default'))
                ->to($invite->email)->send(new ListingRemovedConfirmation($invite)), 'removal confirmation');

            // Reply removals are reported by the reply processor, with the reply attached.
            if ($source === 'link') {
                $this->alertAdmins($invite, 'removed');
            }
        }

        return $done;
    }

    /**
     * Put back a listing the business removed itself, when it asks for it
     * back. Returns false if it isn't currently removed at the owner's request
     * (e.g. an admin rejected it), so a reply can never undo an admin decision.
     */
    public function restore(ListingInvite $invite): bool
    {
        $done = DB::transaction(function () use ($invite) {
            $invite = ListingInvite::with('listing')->lockForUpdate()->find($invite->id);
            if (! $invite || ! $invite->listingRemovedByOwner()) {
                return false;
            }

            $invite->listing->forceFill([
                'status'           => 'approved',
                'approved_at'      => now(),
                'rejection_reason' => null,
                'rejected_at'      => null,
                'rejected_by'      => null,
            ])->save();

            // Ready for another removal later, if they change their mind again.
            $invite->update([
                'removal_requested_at' => null,
                'removal_source'       => null,
                'removal_note'         => null,
                'restored_at'          => now(),
            ]);

            return true;
        });

        if ($done) {
            $invite->refresh();
            $this->safely(fn () => Mail::mailer(config('listing_invites.mailer') ?: config('mail.default'))
                ->to($invite->email)->send(new ListingRestoredConfirmation($invite)), 'restore confirmation');
        }

        return $done;
    }

    /**
     * Email and notify every admin: a listing removed (by link or reply),
     * restored, or a reply that needs reading ($action: removed|restored|review).
     */
    public function alertAdmins(?ListingInvite $invite, string $action, ?InboundListingEmail $email = null): void
    {
        $listing = $invite?->listing;
        $title = match ($action) {
            'removed'  => 'Listing removed by owner',
            'restored' => 'Listing put back by owner',
            default    => 'Invite reply to read',
        };
        $message = ($listing ? "\"{$listing->title}\": " : '')
            . ($email ? "reply from {$email->from_email}." : ($action === 'restored' ? 'put back using the link in our email.' : 'removed using the link in the invite.'));

        foreach (User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->get() as $admin) {
            $this->safely(fn () => Mail::to($admin->email)->send(new ListingInboxAlert($action, $invite, $email)), 'admin alert mail');
            $this->safely(fn () => UserNotification::create([
                'user_id'    => $admin->id,
                'type'       => 'listing_invite_reply',
                'title'      => $title,
                'message'    => $message,
                'data'       => ['inbound_email_id' => $email?->id, 'listing_id' => $listing?->id, 'action' => $action],
                'action_url' => $listing ? route('admin.listings.edit', $listing->slug) : null,
            ]), 'admin alert notification');
        }
    }

    private function safely(callable $fn, string $what): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            Log::warning("Listing invite: {$what} failed: " . $e->getMessage());
        }
    }
}
