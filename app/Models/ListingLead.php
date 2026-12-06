<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A tap on a listing's WhatsApp or Call button, recorded by our own server
 * (no cookies, no IP, no personal data) so it counts even when a visitor
 * declines Google Analytics.
 */
class ListingLead extends Model
{
    public const UPDATED_AT = null;

    public const METHODS = ['whatsapp', 'call'];

    protected $fillable = ['listing_id', 'method', 'referrer_path'];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
