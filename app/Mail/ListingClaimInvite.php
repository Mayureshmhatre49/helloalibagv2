<?php

namespace App\Mail;

use App\Models\ListingInvite;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * "You're on Hello Alibaug — claim your listing" sent to a business we
 * listed ourselves. Sent at once (not queued) so the admin sees failures.
 * Replies go to the listings@ inbox and are matched back by Message-ID / ref.
 */
class ListingClaimInvite extends Mailable
{
    public function __construct(public ListingInvite $invite) {}

    public function envelope(): Envelope
    {
        $from = new Address(config('listing_invites.address'), config('listing_invites.name'));

        return new Envelope(
            from: $from,
            replyTo: [$from],
            subject: "{$this->invite->listing->title} is now on Hello Alibaug [{$this->invite->ref}]",
        );
    }

    public function headers(): Headers
    {
        return new Headers(messageId: $this->invite->messageId());
    }

    public function content(): Content
    {
        $listing = $this->invite->listing;

        return new Content(markdown: 'emails.invites.claim', with: [
            'listing'    => $listing,
            'listingUrl' => route('listing.show', [$listing->category->slug, $listing->slug]),
            'claimUrl'   => route('listing.claim', $listing->slug),
            'removalUrl' => $this->invite->removalUrl(),
            'ref'        => $this->invite->ref,
            'wording'    => self::wording($listing->category?->slug),
        ]);
    }

    /**
     * Words that fit the kind of business: a villa has rooms, not a menu; a
     * builder has clients, not guests.
     *
     * @return array{kind: string, people: string, manage: string, details: string}
     */
    public static function wording(?string $category): array
    {
        return match ($category) {
            'eat' => ['kind' => 'restaurants and cafes', 'people' => 'guests',
                'manage' => 'upload your own photos and menu', 'details' => 'timings, prices'],
            'stay' => ['kind' => 'stays', 'people' => 'guests',
                'manage' => 'upload your own photos, rooms and rates', 'details' => 'availability, prices'],
            'explore' => ['kind' => 'places and experiences', 'people' => 'visitors',
                'manage' => 'upload your own photos', 'details' => 'timings, prices'],
            'events' => ['kind' => 'events and venues', 'people' => 'visitors',
                'manage' => 'upload your own photos and event details', 'details' => 'dates, prices'],
            'services' => ['kind' => 'local businesses and services', 'people' => 'clients',
                'manage' => 'upload photos of your work and list your services', 'details' => 'hours, services'],
            'real-estate' => ['kind' => 'properties and developers', 'people' => 'buyers',
                'manage' => 'upload your own photos and project details', 'details' => 'prices, availability'],
            default => ['kind' => 'local businesses', 'people' => 'visitors',
                'manage' => 'upload your own photos', 'details' => 'timings, prices'],
        };
    }
}
