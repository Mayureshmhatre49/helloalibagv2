{{--
  Events: wedding, party and corporate venues, retreats and event planners.
  Layout rules: docs/listing-layouts.md. People first check what kind of event it
  suits, how many guests it holds, indoor or outdoor, and the catering policy, then
  whether their date is free. Included from listing/show.blade.php.
--}}
@php
    $attr = fn (string $key) => $listing->listingAttributes->where('attribute_key', $key)->first()?->attribute_value;

    $eventType = ($v = $attr('event_type')) ? ([
        'wedding' => 'Weddings', 'corporate' => 'Corporate events', 'party' => 'Parties & celebrations', 'workshop' => 'Workshops & retreats',
    ][$v] ?? Str::headline($v)) : null;
    $capacity = (int) $attr('max_capacity');
    $setting  = ($v = $attr('venue_type')) ? ([
        'indoor' => 'Indoor', 'outdoor' => 'Outdoor', 'both' => 'Indoor & outdoor',
    ][$v] ?? Str::headline($v)) : null;
    $catering = ($v = $attr('catering')) ? ([
        'yes' => 'In-house catering', 'external' => 'Outside caterers allowed', 'no' => 'No catering',
    ][$v] ?? Str::headline($v)) : null;

    $badges = array_values(array_filter([
        $listing->is_verified ? ['icon' => 'verified', 'label' => 'Verified'] : null,
        $eventType ? ['icon' => 'celebration', 'label' => $eventType] : null,
    ]));

    $chips = array_values(array_filter([
        $eventType ? ['icon' => 'celebration', 'label' => $eventType] : null,
        $capacity  ? ['icon' => 'groups', 'label' => 'Up to ' . number_format($capacity) . ' guests'] : null,
        $setting   ? ['icon' => 'park', 'label' => $setting] : null,
        $catering  ? ['icon' => 'restaurant', 'label' => $catering] : null,
    ]));

    $facts = array_values(array_filter([
        $eventType ? ['icon' => 'celebration', 'label' => 'Best for', 'value' => $eventType] : null,
        $capacity  ? ['icon' => 'groups', 'label' => 'Capacity', 'value' => 'Up to ' . number_format($capacity) . ' guests'] : null,
        $setting   ? ['icon' => 'park', 'label' => 'Setting', 'value' => $setting] : null,
        $catering  ? ['icon' => 'restaurant', 'label' => 'Catering', 'value' => $catering] : null,
        $listing->price ? ['icon' => 'payments', 'label' => 'Starting price', 'value' => '₹' . number_format((float) $listing->price) . ' onwards'] : null,
    ]));

    $talkLabel = 'Check your date with the venue';
    $waIntent  = 'Is it available for my event on __? We expect about __ guests.';

    $blocks = [
        ['id' => 'venue-details', 'label' => 'Venue details', 'view' => 'listing.partials.page._facts', 'show' => (bool) $facts,
         'with' => ['factsId' => 'venue-details', 'factsHeading' => 'Venue details']],
        ['id' => 'about', 'label' => 'About', 'view' => 'listing.partials.page._about', 'show' => (bool) $listing->description,
         'with' => ['aboutHeading' => 'About this venue']],
        ['id' => 'features', 'label' => 'Facilities', 'view' => 'listing.partials.page._features', 'show' => $listing->amenities->isNotEmpty(),
         'with' => ['featuresHeading' => 'Facilities']],
        ['id' => 'location', 'label' => 'Location', 'view' => 'listing.partials.page._location'],
        ['id' => 'guest-reviews', 'label' => 'Reviews', 'view' => 'listing.partials.page._reviews'],
        ['id' => 'faqs', 'label' => "FAQ's", 'view' => 'listing.partials.page._faqs'],
    ];

    $cardPrice     = $listing->price;
    $cardPriceUnit = 'onwards';
    $cardPriceNote = 'Starting price. Final cost depends on date, guests and menu.';
    $cardTitle     = 'Check availability';
    $cardSubtitle  = 'Share your date and guest count; the venue replies with prices.';
    $formDates     = 'single';
    $dateLabel     = 'Event date';
    $guestsLabel   = 'Expected guests';
    $messagePlaceholder = 'Type of event, timings, food or decor needs… *';
    $ctaLabel      = 'Check availability';
    $barLabel      = $capacity ? 'Up to ' . number_format($capacity) . ' guests' : 'Ask for prices';
    $barCta        = 'Check date';
@endphp

@include('listing.partials.page._layout')
