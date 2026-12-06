<?php

namespace App\Support;

/** Listing titles often carry a locality or tagline: "Name, Mandwa", "Name - Turnkey interiors", "Name | 6BHK villa". */
class ListingName
{
    public static function short(string $title): string
    {
        $short = trim(preg_split('/\s*(?:,|\s-\s|\s–\s|\|)\s*/u', $title, 2)[0] ?? '');

        return $short !== '' ? $short : $title;
    }
}
