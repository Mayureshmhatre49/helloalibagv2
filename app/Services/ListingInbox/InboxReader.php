<?php

namespace App\Services\ListingInbox;

interface InboxReader
{
    /** @return iterable<InboundEmail> messages received in the last $days days */
    public function recent(int $days): iterable;
}
