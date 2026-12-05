<?php

namespace App\Mail;

use App\Models\ListingInvite;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the business their page has been taken down. */
class ListingRemovedConfirmation extends Mailable
{
    public function __construct(public ListingInvite $invite) {}

    public function envelope(): Envelope
    {
        $from = new Address(config('listing_invites.address'), config('listing_invites.name'));

        return new Envelope(
            from: $from,
            replyTo: [$from],
            subject: "We've removed {$this->invite->listing->title} from Hello Alibaug [{$this->invite->ref}]",
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.invites.removed', with: [
            'listing'   => $this->invite->listing,
            'relistUrl' => $this->invite->removalUrl(),
        ]);
    }
}
