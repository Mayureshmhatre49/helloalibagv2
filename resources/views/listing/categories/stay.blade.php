{{--
  Stay: villas, homestays, resorts, cottages. Layout rules: docs/listing-layouts.md.
  People first check who fits (guests, bedrooms, bathrooms), the price per night
  and the amenities, then the house rules. Included from listing/show.blade.php.
--}}
@php
    $attr = fn (string $key) => $listing->listingAttributes->where('attribute_key', $key)->first()?->attribute_value;

    $propertyType = ($p = $attr('property_type')) ? ([
        'villa' => 'Villa', 'apartment' => 'Apartment', 'cottage' => 'Cottage',
        'resort' => 'Resort', 'homestay' => 'Homestay',
    ][strtolower($p)] ?? Str::headline($p)) : null;
    $bedrooms  = (int) $attr('bedrooms');
    $bathrooms = (int) $attr('bathrooms');
    $maxGuests = (int) $attr('max_guests');
    $checkIn   = $attr('check_in') ? \App\Support\ListingHours::format($attr('check_in')) : null;
    $checkOut  = $attr('check_out') ? \App\Support\ListingHours::format($attr('check_out')) : null;
    $minStay   = (int) $attr('min_stay');
    $hasPool   = $listing->amenities->contains(fn ($a) => Str::contains(Str::lower($a->name), 'pool'));

    $badges = array_values(array_filter([
        $listing->is_verified ? ['icon' => 'verified', 'label' => 'Verified'] : null,
        $propertyType ? ['icon' => 'villa', 'label' => $propertyType] : null,
        $hasPool ? ['icon' => 'pool', 'label' => 'Pool'] : null,
    ]));

    $chips = array_values(array_filter([
        $maxGuests ? ['icon' => 'group', 'label' => 'Up to ' . $maxGuests . ' guests'] : null,
        $bedrooms  ? ['icon' => 'bed', 'label' => $bedrooms . ' ' . Str::plural('bedroom', $bedrooms)] : null,
        $bathrooms ? ['icon' => 'bathtub', 'label' => $bathrooms . ' ' . Str::plural('bath', $bathrooms)] : null,
        $propertyType ? ['icon' => 'home', 'label' => $propertyType] : null,
    ]));

    $rules = array_values(array_filter([
        $checkIn  ? ['icon' => 'login', 'label' => 'Check-in', 'value' => 'From ' . $checkIn] : null,
        $checkOut ? ['icon' => 'logout', 'label' => 'Check-out', 'value' => 'By ' . $checkOut] : null,
        $minStay  ? ['icon' => 'nights_stay', 'label' => 'Minimum stay', 'value' => $minStay . ' ' . Str::plural('night', $minStay)] : null,
        $maxGuests ? ['icon' => 'group', 'label' => 'Guest limit', 'value' => $maxGuests . ' guests'] : null,
    ]));

    $talkLabel = 'Ask the host about your dates';
    $waIntent  = 'Is it available on my dates? We are __ guests.';

    $blocks = [
        ['id' => 'features', 'label' => 'Amenities', 'view' => 'listing.partials.page._features', 'show' => $listing->amenities->isNotEmpty(),
         'with' => ['featuresHeading' => 'Amenities']],
        ['id' => 'about', 'label' => 'About', 'view' => 'listing.partials.page._about', 'show' => (bool) $listing->description,
         'with' => ['aboutHeading' => 'About this stay']],
        ['id' => 'stay-rules', 'label' => 'Stay rules', 'view' => 'listing.partials.page._facts', 'show' => (bool) $rules,
         'with' => ['facts' => $rules, 'factsId' => 'stay-rules', 'factsHeading' => 'Stay rules']],
        ['id' => 'location', 'label' => 'Location', 'view' => 'listing.partials.page._location'],
        ['id' => 'guest-reviews', 'label' => 'Reviews', 'view' => 'listing.partials.page._reviews'],
        ['id' => 'faqs', 'label' => "FAQ's", 'view' => 'listing.partials.page._faqs'],
    ];

    $cardPrice     = $listing->price;
    $cardPriceUnit = 'per night';
    $cardPriceNote = 'Starting price. Weekend and holiday rates may differ; confirm with the host.';
    $cardTitle     = 'Check availability';
    $cardSubtitle  = 'Send your dates and the host will reply with the rate.';
    $formDates     = 'range';
    $dateLabel     = 'Check-in';
    $date2Label    = 'Check-out';
    $guestsLabel   = 'Guests';
    $messagePlaceholder = 'Anything the host should know? Occasion, meals, pets… *';
    $ctaLabel      = 'Check availability';
    $barPrice      = $listing->price;
    $barPriceUnit  = ' / night';
    $barLabel      = 'Ask for rates';
    $barCta        = 'Check dates';
@endphp

@include('listing.partials.page._layout')
