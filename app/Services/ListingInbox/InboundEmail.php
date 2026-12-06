<?php

namespace App\Services\ListingInbox;

use Carbon\CarbonImmutable;

/** One message read from the listings@ inbox. */
final class InboundEmail
{
    public function __construct(
        public readonly string $messageId,
        public readonly string $from,
        public readonly string $subject,
        public readonly string $text,
        public readonly array $referencedIds = [],   // In-Reply-To + References, without <>
        public readonly ?CarbonImmutable $date = null,
        public readonly string $authenticationResults = '', // topmost Authentication-Results header (added by our mail host)
    ) {}

    /**
     * Whether our mail host verified the From address: dmarc=pass, or a
     * dkim=pass whose signing domain (header.d) is the From domain or a parent
     * of it. A bare From header is trivially forged, so nothing is done
     * automatically for a reply that fails this.
     */
    public function senderAuthenticated(): bool
    {
        $fromDomain = strtolower(substr(strrchr($this->from, '@') ?: '', 1));
        if ($fromDomain === '' || $this->authenticationResults === '') {
            return false;
        }

        // Drop (comments), which may contain ';', then look at each method result.
        $results = preg_replace('/\([^()]*\)/', '', $this->authenticationResults);

        foreach (array_slice(explode(';', $results), 1) as $result) {
            $result = strtolower(trim($result));

            if (preg_match('/^dmarc\s*=\s*pass\b/', $result)) {
                // header.from, when given, must be the From domain we act on.
                if (! preg_match('/\bheader\.from\s*=\s*"?([^\s";]+)/', $result, $m) || $m[1] === $fromDomain) {
                    return true;
                }
            }

            if (preg_match('/^dkim\s*=\s*pass\b/', $result)
                && preg_match('/\bheader\.d\s*=\s*"?([^\s";]+)/', $result, $m)
                && ($m[1] === $fromDomain || str_ends_with($fromDomain, '.' . $m[1]))) {
                return true;
            }
        }

        return false;
    }
}
