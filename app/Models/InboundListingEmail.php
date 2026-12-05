<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InboundListingEmail extends Model
{
    protected $fillable = ['message_id', 'listing_invite_id', 'from_email', 'subject', 'action', 'excerpt', 'received_at'];

    protected $casts = ['received_at' => 'datetime'];

    public function invite(): BelongsTo
    {
        return $this->belongsTo(ListingInvite::class, 'listing_invite_id');
    }
}
