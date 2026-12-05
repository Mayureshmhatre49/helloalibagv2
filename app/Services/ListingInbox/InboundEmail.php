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
    ) {}
}
