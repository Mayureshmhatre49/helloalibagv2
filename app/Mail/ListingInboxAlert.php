<?php

namespace App\Mail;

use App\Models\InboundListingEmail;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells admins about a reply to an invite: a removal done, or one to read. */
class ListingInboxAlert extends Mailable
{
    public function __construct(public InboundListingEmail $email) {}

    public function envelope(): Envelope
    {
        $title = $this->email->invite?->listing?->title ?? 'unknown listing';

        return new Envelope(subject: $this->email->action === 'removed'
            ? "Listing removed at owner's request: {$title}"
            : "Reply to read in listings@: {$title}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.invites.inbox-alert');
    }
}
