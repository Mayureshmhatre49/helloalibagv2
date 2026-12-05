<?php

namespace App\Mail;

use App\Models\InboundListingEmail;
use App\Models\ListingInvite;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells admins what happened after a claim invite: the business removed its
 * listing (by link or reply), asked for it back, or sent a reply to read.
 */
class ListingInboxAlert extends Mailable
{
    public function __construct(
        public string $action,                 // removed | restored | review
        public ?ListingInvite $invite,
        public ?InboundListingEmail $email = null,
    ) {}

    public function envelope(): Envelope
    {
        $title = $this->invite?->listing?->title ?? 'unknown listing';

        return new Envelope(subject: match ($this->action) {
            'removed'  => "Listing removed at owner's request: {$title}",
            'restored' => "Listing put back at owner's request: {$title}",
            default    => "Reply to read in listings@: {$title}",
        });
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.invites.inbox-alert');
    }
}
