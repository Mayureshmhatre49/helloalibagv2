<?php

namespace App\Mail;

use App\Models\ListingClaim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ListingClaimRejected extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Drop the job (instead of failing) if a serialized model was deleted before it ran. */
    public $deleteWhenMissingModels = true;

    public function __construct(public ListingClaim $claim) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Update on your business claim: ' . $this->claim->listing->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.claims.rejected');
    }
}
