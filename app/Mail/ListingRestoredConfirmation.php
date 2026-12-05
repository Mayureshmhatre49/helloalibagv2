<?php

namespace App\Mail;

use App\Models\ListingInvite;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the business their page is live again. */
class ListingRestoredConfirmation extends Mailable
{
    public function __construct(public ListingInvite $invite) {}

    public function envelope(): Envelope
    {
        $from = new Address(config('listing_invites.address'), config('listing_invites.name'));

        return new Envelope(
            from: $from,
            replyTo: [$from],
            subject: "{$this->invite->listing->title} is back on Hello Alibaug [{$this->invite->ref}]",
        );
    }

    public function content(): Content
    {
        $listing = $this->invite->listing;

        return new Content(markdown: 'emails.invites.restored', with: [
            'listing'    => $listing,
            'listingUrl' => route('listing.show', [$listing->category->slug, $listing->slug]),
            'claimUrl'   => route('listing.claim', $listing->slug),
        ]);
    }
}
