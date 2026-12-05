<?php

namespace App\Services\ListingInbox;

use App\Models\InboundListingEmail;
use App\Models\ListingInvite;
use App\Services\ListingInviteService;
use Illuminate\Support\Str;

/**
 * Decides what to do with one reply in the listings@ inbox.
 *
 * Takes the listing down automatically only when ALL of these hold:
 *  - the reply is matched to an invite (Message-ID it replies to, or the
 *    [HA-XXXXXX] reference in the subject or body);
 *  - it comes from the exact address the invite was sent to;
 *  - the reply's own text (quoted history removed) clearly asks for removal
 *    and doesn't say "don't remove".
 * Anything else is left for an admin to read, and admins are told about it.
 */
class ReplyProcessor
{
    // Clear requests to take the page down. "Remove the old photo" must not match.
    private const REMOVAL = '/\b(?:take\s+(?:it|this|that|us|me|the\s+(?:page|listing))\s+down|take\s*down|unlist|de-?list|opt[\s-]?out|unsubscribe|do\s+not\s+list|don\'?t\s+list|(?:remove|delete)\s+(?:us|me|it)\b|(?:remove|delete)\s+(?:the|this|our|my)\s+(?:listing|page|business|restaurant|cafe|profile|entry|name)|(?:remove|delete)\s+[^.\n]{0,60}\bfrom\s+(?:your|the)\s+(?:site|website|directory|platform|page|listing))/i';

    // Very short replies ("Remove", "Please delete.") count too.
    private const SHORT_REMOVAL = '/\b(remove|delete)\b/i';

    private const NEGATED = '/\b(?:don\'?t|do\s+not|no\s+need\s+to|never|please\s+don\'?t|not\s+to)\s+(?:remove|delete|take|unlist)/i';

    public function __construct(private ListingInviteService $invites) {}

    /** @return string|null the action taken (removed|review), or null if already handled / ignored */
    public function process(InboundEmail $email): ?string
    {
        if (InboundListingEmail::where('message_id', $email->messageId)->exists()) {
            return null;
        }

        // Our own outgoing mail, bounces and auto-replies are not answers from the business.
        if ($email->from === strtolower(config('listing_invites.address'))
            || preg_match('/^(mailer-daemon|postmaster|no-?reply)@/i', $email->from)) {
            return null;
        }

        $invite = $this->matchInvite($email);
        $ownText = $this->ownText($email->text);
        $asksRemoval = $this->asksRemoval($ownText . "
" . $this->subjectWithoutPrefix($email->subject));

        $action = ($invite && $asksRemoval && $email->from === strtolower($invite->email)
                && ! $this->isAutoReply($email))
            ? 'removed'
            : 'review';

        $record = InboundListingEmail::create([
            'message_id'        => Str::limit($email->messageId, 250, ''),
            'listing_invite_id' => $invite?->id,
            'from_email'        => Str::limit($email->from, 250, ''),
            'subject'           => Str::limit($email->subject, 250, ''),
            'action'            => $action,
            'excerpt'           => Str::limit(trim(preg_replace('/\s+/', ' ', $ownText)), 500),
            'received_at'       => $email->date,
        ]);

        if ($action === 'removed' && ! $this->invites->takeDown($invite, 'reply', $record->excerpt)) {
            $record->update(['action' => 'review']); // already removed earlier
        }

        $this->invites->alertAdmins($record->fresh('invite.listing'));

        return $record->action;
    }

    public function asksRemoval(string $text): bool
    {
        if (preg_match(self::NEGATED, $text)) {
            return false;
        }

        return preg_match(self::REMOVAL, $text)
            || (str_word_count($text) <= 12 && preg_match(self::SHORT_REMOVAL, $text));
    }

    private function matchInvite(InboundEmail $email): ?ListingInvite
    {
        foreach ($email->referencedIds as $id) {
            if (preg_match('/^invite-([A-Za-z0-9]{20,64})@helloalibaug\.com$/', $id, $m)
                && $invite = ListingInvite::where('token', $m[1])->first()) {
                return $invite;
            }
        }

        if (preg_match('/\bHA-([A-HJ-NP-Z2-9]{6})\b/i', $email->subject . ' ' . $email->text, $m)) {
            return ListingInvite::where('ref', 'HA-' . strtoupper($m[1]))->first();
        }

        return null;
    }

    /** The text the sender wrote, without the quoted original underneath. */
    public function ownText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Cut at the usual "reply header" lines that start the quoted original.
        $markers = [
            '/^\s*On .{0,200}wrote:\s*$/mi',
            '/^\s*-{2,}\s*Original Message\s*-{2,}/mi',
            '/^\s*_{5,}\s*$/m',
            '/^\s*From:\s.*$/mi',
            '/^\s*Sent from my /mi',
        ];
        foreach ($markers as $re) {
            if (preg_match($re, $text, $m, PREG_OFFSET_CAPTURE)) {
                $text = substr($text, 0, $m[0][1]);
            }
        }

        $lines = array_filter(explode("\n", $text), fn ($l) => ! str_starts_with(ltrim($l), '>'));

        return trim(implode("\n", $lines));
    }

    private function subjectWithoutPrefix(string $subject): string
    {
        // "Re: X is now on Hello Alibaug [HA-...]" is our own subject: only a changed subject counts.
        return str_contains($subject, 'is now on Hello Alibaug') ? '' : $subject;
    }

    private function isAutoReply(InboundEmail $email): bool
    {
        return (bool) preg_match('/^(auto(matic)?[\s-]?reply|out of (the )?office|autoresponse)/i', $email->subject);
    }
}
