<?php

namespace App\Services\Ai;

use RuntimeException;

/** A draft could not be produced. The message is safe to show to the owner. */
class ListingWriterException extends RuntimeException
{
}
