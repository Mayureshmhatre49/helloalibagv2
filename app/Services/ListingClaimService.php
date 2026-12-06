<?php

namespace App\Services;

use App\Mail\ListingClaimApproved;
use App\Mail\ListingClaimRejected;
use App\Mail\ListingClaimSubmitted;
use App\Models\Listing;
use App\Models\ListingClaim;
use App\Models\Role;
use App\Models\User;
use App\Models\UserNotification;
use App\Observers\ListingObserver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class ListingClaimService
{
    /** Start of the listing's verification_note when its owner was verified through a claim. */
    public const VERIFICATION_NOTE_PREFIX = 'Claimed by ';

    /**
     * Record a claim. Throws a ValidationException (shown on the form) when
     * the user's email is unverified, the listing can't be claimed, or this
     * user already has a claim being reviewed.
     */
    public function submit(Listing $listing, User $user, array $data): ListingClaim
    {
        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['claim' => 'Please verify your email address before claiming a business. Use the link we emailed you, or request a new one from your account.']);
        }

        $claim = DB::transaction(function () use ($listing, $user, $data) {
            // Lock the listing row so two simultaneous submissions can't both pass the checks.
            $listing = Listing::whereKey($listing->id)->lockForUpdate()->firstOrFail();

            if (! $listing->isClaimable()) {
                throw ValidationException::withMessages(['claim' => 'This listing has already been claimed or verified.']);
            }

            // One pending claim per person. Another person's pending claim must
            // not block this one (a squatter could otherwise lock the real owner
            // out): admins see competing claims side by side and approve one.
            if ($listing->claims()->pending()->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['claim' => 'You have already sent a claim for this listing. We will email you once it has been reviewed.']);
            }

            return ListingClaim::create([
                'listing_id'     => $listing->id,
                'user_id'        => $user->id,
                'claimant_name'  => $data['claimant_name'],
                'claimant_role'  => $data['claimant_role'],
                'business_phone' => $data['business_phone'],
                'business_email' => $data['business_email'],
                'proof'          => $data['proof'] ?? null,
                'message'        => $data['message'] ?? null,
                'status'         => 'pending',
            ]);
        });

        foreach (User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->get() as $admin) {
            $this->safely(fn () => Mail::to($admin->email)->send(new ListingClaimSubmitted($claim)), 'claim submitted mail');
            $this->safely(fn () => UserNotification::create([
                'user_id'    => $admin->id,
                'type'       => 'listing_claim_submitted',
                'title'      => 'New Business Claim',
                'message'    => "{$claim->claimant_name} claimed \"{$claim->listing->title}\".",
                'data'       => ['claim_id' => $claim->id, 'listing_id' => $claim->listing_id],
                'action_url' => route('admin.claims.index', ['status' => 'pending']),
            ]), 'claim submitted notification');
        }

        return $claim;
    }

    /**
     * Hand the listing to the claimant. Returns false (changing nothing) if
     * the claim is no longer pending or the listing is no longer claimable.
     */
    public function approve(ListingClaim $claim, User $admin, ?string $note = null): bool
    {
        $approved = DB::transaction(function () use ($claim, $admin, $note) {
            $claim = ListingClaim::whereKey($claim->id)->lockForUpdate()->firstOrFail();
            $listing = Listing::whereKey($claim->listing_id)->lockForUpdate()->firstOrFail();

            if (! $claim->isPending() || ! $listing->isClaimable()) {
                return false;
            }

            $listing->forceFill([
                'created_by'        => $claim->user_id,
                'is_verified'       => true,
                'verified_at'       => now(),
                'verified_by'       => $admin->id,
                'verification_note' => self::VERIFICATION_NOTE_PREFIX . "{$claim->claimant_name} ({$claim->claimant_role}), claim #{$claim->id}",
            ])->save();

            // A regular member becomes a business owner so they get the owner dashboard.
            // Never change an admin's role.
            $claimant = $claim->user;
            if (! $claimant->isAdmin() && ! $claimant->isOwner() && ($ownerRole = Role::getBySlug('owner'))) {
                $claimant->forceFill(['role_id' => $ownerRole->id])->save();
            }

            $claim->update([
                'status'      => 'approved',
                'admin_note'  => $note,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            // Competing claims on the same listing can no longer succeed.
            $competing = ListingClaim::where('listing_id', $listing->id)->pending()->pluck('id');
            ListingClaim::whereKey($competing)->update([
                'status'      => 'rejected',
                'admin_note'  => 'Another claim for this business was approved.',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $competing;
        });

        if ($approved !== false) {
            ListingObserver::invalidateCaches();
            $claim->refresh();
            $this->notifyClaimant($claim, 'approved');

            foreach (ListingClaim::whereKey($approved)->get() as $other) {
                $this->notifyClaimant($other, 'rejected');
            }

            return true;
        }

        return $approved;
    }

    public function reject(ListingClaim $claim, User $admin, string $reason): bool
    {
        $applied = ListingClaim::whereKey($claim->id)->where('status', 'pending')->update([
            'status'      => 'rejected',
            'admin_note'  => $reason,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        if ($applied > 0) {
            $this->notifyClaimant($claim->refresh(), 'rejected');
        }

        return $applied > 0;
    }

    private function notifyClaimant(ListingClaim $claim, string $outcome): void
    {
        $approved = $outcome === 'approved';

        $this->safely(fn () => Mail::to($claim->user->email)->send(
            $approved ? new ListingClaimApproved($claim) : new ListingClaimRejected($claim)
        ), "claim {$outcome} mail");

        $this->safely(fn () => UserNotification::create([
            'user_id'    => $claim->user_id,
            'type'       => "listing_claim_{$outcome}",
            'title'      => $approved ? 'Your business claim was approved' : 'Your business claim was not approved',
            'message'    => $approved
                ? "\"{$claim->listing->title}\" is now managed by you."
                : "Your claim for \"{$claim->listing->title}\" was not approved.",
            'data'       => ['claim_id' => $claim->id, 'listing_id' => $claim->listing_id],
            'action_url' => $approved ? route('owner.dashboard') : route('listing.show', [$claim->listing->category->slug, $claim->listing->slug]),
        ]), "claim {$outcome} notification");
    }

    private function safely(callable $fn, string $what): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            Log::warning("Listing claim: {$what} failed: " . $e->getMessage());
        }
    }
}
