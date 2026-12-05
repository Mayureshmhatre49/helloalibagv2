<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A request by a business owner or manager to take over a listing that the
 * Hello Alibaug team created. Nothing changes hands until an admin approves.
 */
class ListingClaim extends Model
{
    public const ROLES = ['owner' => 'Owner', 'manager' => 'Manager'];

    protected $fillable = [
        'listing_id', 'user_id', 'claimant_name', 'claimant_role', 'business_phone',
        'business_email', 'proof', 'message', 'status', 'admin_note', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
