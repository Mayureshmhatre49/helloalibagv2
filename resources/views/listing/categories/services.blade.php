{{--
  Services: transfers and ferries, private chefs, housekeeping, photographers,
  guides, spa at home. Layout rules: docs/listing-layouts.md. People hire on
  reviews and past work first, then check the area covered and when they are
  available, so reviews sit high. Included from listing/show.blade.php.
--}}
@php
    $attr = fn (string $key) => $listing->listingAttributes->where('attribute_key', $key)->first()?->attribute_value;

    $service = ($v = $attr('service_type')) ? ([
        'transport' => 'Transport / Ferry', 'chef' => 'Private Chef', 'cleaning' => 'Housekeeping',
        'photography' => 'Photography', 'tour_guide' => 'Tour Guide', 'spa' => 'Spa / Massage',
    ][$v] ?? Str::headline($v)) : null;
    $availability = ($v = $attr('availability')) ? ([
        'daily' => 'Daily', 'weekends' => 'Weekends Only', 'on_demand' => 'On Demand',
    ][$v] ?? Str::headline($v)) : null;
    $experience = $attr('experience');
    $coverage   = $attr('coverage_area');
    $hours      = \App\Support\ListingHours::range($attr('opens_at'), $attr('closes_at'));
    $name       = \App\Support\ListingName::short($listing->title);

    $badges = array_values(array_filter([
        $listing->is_verified ? ['icon' => 'verified', 'label' => 'Verified'] : null,
        $service ? ['icon' => 'handyman', 'label' => $service] : null,
    ]));

    $chips = array_values(array_filter([
        $service      ? ['icon' => 'handyman', 'label' => $service] : null,
        $coverage     ? ['icon' => 'map', 'label' => $coverage] : null,
        $availability ? ['icon' => 'event_available', 'label' => $availability] : null,
        $experience   ? ['icon' => 'workspace_premium', 'label' => $experience] : null,
    ]));

    $facts = array_values(array_filter([
        $service      ? ['icon' => 'handyman', 'label' => 'Service', 'value' => $service] : null,
        $coverage     ? ['icon' => 'map', 'label' => 'Area covered', 'value' => $coverage] : null,
        $availability ? ['icon' => 'event_available', 'label' => 'Availability', 'value' => $availability] : null,
        $hours        ? ['icon' => 'schedule', 'label' => 'Hours', 'value' => $hours] : null,
        $experience   ? ['icon' => 'workspace_premium', 'label' => 'Experience', 'value' => $experience] : null,
        $listing->price ? ['icon' => 'payments', 'label' => 'Starting price', 'value' => '₹' . number_format((float) $listing->price) . ' onwards'] : null,
    ]));

    $talkLabel = 'Talk to ' . $name;
    $waIntent  = 'I need a quote for __ on __.';

    $blocks = [
        ['id' => 'at-a-glance', 'label' => 'At a glance', 'view' => 'listing.partials.page._facts', 'show' => (bool) $facts],
        ['id' => 'guest-reviews', 'label' => 'Reviews', 'view' => 'listing.partials.page._reviews'],
        ['id' => 'about', 'label' => 'About', 'view' => 'listing.partials.page._about', 'show' => (bool) $listing->description,
         'with' => ['aboutHeading' => 'About this service']],
        ['id' => 'features', 'label' => 'What you get', 'view' => 'listing.partials.page._features', 'show' => $listing->amenities->isNotEmpty(),
         'with' => ['featuresHeading' => 'What you get']],
        ['id' => 'location', 'label' => 'Based in', 'view' => 'listing.partials.page._location', 'with' => ['mapHeading' => 'Based in']],
        ['id' => 'faqs', 'label' => "FAQ's", 'view' => 'listing.partials.page._faqs'],
    ];

    $cardPrice     = $listing->price;
    $cardPriceUnit = 'onwards';
    $cardPriceNote = 'Starting price. Ask for an exact quote.';
    $cardTitle     = 'Get a quote';
    $cardSubtitle  = "Tell {$name} what you need and when.";
    $formDates     = 'single';
    $dateLabel     = 'Date needed';
    $messagePlaceholder = 'What do you need? Pickup and drop, number of people, timings… *';
    $ctaLabel      = 'Get Quote';
    $barLabel      = $availability ?: 'Free quote';
    $barCta        = 'Get Quote';
@endphp

@include('listing.partials.page._layout')
