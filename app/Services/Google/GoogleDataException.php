<?php

namespace App\Services\Google;

use RuntimeException;

/** A Google API call failed. The message is safe to show to an admin. */
class GoogleDataException extends RuntimeException {}
