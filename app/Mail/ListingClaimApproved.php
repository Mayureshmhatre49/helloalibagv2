<?php

namespace App\Mail;

use App\Models\ListingClaim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ListingClaimApproved extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Drop the job (instead of failing) if a serialized model was deleted before it ran. */
    public $deleteWhenMissingModels = true;

    public function __construct(public ListingClaim $claim) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your business claim is approved: ' . $this->claim->listing->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.claims.approved');
    }
}
