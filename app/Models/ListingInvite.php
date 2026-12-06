<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ListingInvite extends Model
{
    protected $fillable = [
        'listing_id', 'email', 'token', 'ref', 'sent_by', 'sent_at', 'send_error',
        'removal_requested_at', 'removal_source', 'removal_note', 'restored_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'removal_requested_at' => 'datetime',
        'restored_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ListingInvite $invite) {
            $invite->token ??= Str::random(48);
            $invite->ref ??= self::newRef();
        });
    }

    /** Short code for the subject line, e.g. HA-7K3Q9P (no 0/O/1/I to misread). */
    public static function newRef(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $ref = 'HA-';
            for ($i = 0; $i < 6; $i++) {
                $ref .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (self::where('ref', $ref)->exists());

        return $ref;
    }

    /** Message-ID of the invite email; replies quote it in In-Reply-To / References. */
    public function messageId(): string
    {
        return "invite-{$this->token}@helloalibaug.com";
    }

    /** The listing is hidden because the business asked us (not an admin rejection). */
    public function listingRemovedByOwner(): bool
    {
        return $this->removal_requested_at !== null
            && $this->listing?->status === 'rejected'
            && str_starts_with((string) $this->listing->rejection_reason, \App\Services\ListingInviteService::REMOVAL_REASON);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function removalUrl(): string
    {
        return route('listing.removal.show', $this->token);
    }
}
