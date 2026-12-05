<?php

namespace App\Services;

use App\Mail\ListingClaimInvite;
use App\Mail\ListingInboxAlert;
use App\Mail\ListingRemovedConfirmation;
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
            $listing->invites()->exists()  => 'An invite has already been sent for this listing.',
            default                        => null,
        };
    }

    public function send(Listing $listing, string $email, User $admin): ListingInvite
    {
        if ($reason = $this->blockedReason($listing)) {
            throw new RuntimeException($reason);
        }

        $invite = $listing->invites()->create(['email' => strtolower(trim($email)), 'sent_by' => $admin->id]);

        try {
            Mail::mailer(config('listing_invites.mailer'))->to($invite->email)->send(new ListingClaimInvite($invite));
        } catch (\Throwable $e) {
            $invite->delete(); // not sent: allow another try
            throw new RuntimeException('The email could not be sent: ' . $e->getMessage(), 0, $e);
        }

        $invite->update(['sent_at' => now()]);

        return $invite;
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
        }

        return $done;
    }

    /** Email and notify every admin about a reply read from the inbox. */
    public function alertAdmins(InboundListingEmail $email): void
    {
        $listing = $email->invite?->listing;

        foreach (User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->get() as $admin) {
            $this->safely(fn () => Mail::to($admin->email)->send(new ListingInboxAlert($email)), 'inbox alert mail');
            $this->safely(fn () => UserNotification::create([
                'user_id'    => $admin->id,
                'type'       => 'listing_invite_reply',
                'title'      => $email->action === 'removed' ? 'Listing removed by owner' : 'Invite reply to read',
                'message'    => ($listing ? "\"{$listing->title}\": " : '') . "reply from {$email->from_email}.",
                'data'       => ['inbound_email_id' => $email->id, 'listing_id' => $listing?->id],
                'action_url' => $listing ? route('admin.listings.edit', $listing->slug) : null,
            ]), 'inbox alert notification');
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
