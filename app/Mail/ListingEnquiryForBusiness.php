<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Passes a visitor's enquiry to a business whose page the team added and which
 * hasn't claimed it yet. Sent from listings@; replies go straight to the visitor.
 */
class ListingEnquiryForBusiness extends Mailable
{
    public function __construct(public Inquiry $inquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('listing_invites.address'), config('listing_invites.name')),
            replyTo: [new Address($this->inquiry->email, $this->inquiry->name)],
            subject: "New enquiry for {$this->inquiry->listing->title} from {$this->inquiry->name}",
        );
    }

    public function content(): Content
    {
        $listing = $this->inquiry->listing;
        $invite = $listing->invites()->whereNotNull('sent_at')->latest('id')->first();

        return new Content(markdown: 'emails.invites.enquiry', with: [
            'listing'    => $listing,
            'listingUrl' => route('listing.show', [$listing->category->slug, $listing->slug]),
            'claimUrl'   => route('listing.claim', $listing->slug),
            'removalUrl' => $invite?->removalUrl(),
        ]);
    }
}
