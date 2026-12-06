{{--
  Real Estate: properties (sale / rent / lease) and real estate businesses
  (developers, builders, consultants, interiors, brokers). Layout rules:
  docs/listing-layouts.md. Included from listing/show.blade.php.
--}}
@php
    $attr = fn (string $key) => $listing->listingAttributes->where('attribute_key', $key)->first()?->attribute_value;

    $listingType        = strtolower((string) $attr('listing_type'));
    $isBusiness         = $listingType === 'business';
    $areaSqft           = $attr('area_sqft');
    $facing             = $attr('facing');
    $constructionStatus = $attr('construction_status');
    $reraNumber         = $attr('rera_number');
    $coverageArea       = $attr('coverage_area');
    $experience         = $attr('experience');
    $availability       = $attr('availability');

    $typeLabel = match ($listingType) {
        'sale', 'for sale'    => 'For Sale',
        'rent', 'for rent'    => 'For Rent',
        'lease', 'long lease' => 'Long Lease',
        'business'            => 'Real Estate Business',
        default               => null,
    };
    $propertyLabel = ($p = $attr('re_property_type')) ? ([
        'plot' => 'Plot / Land', 'villa' => 'Villa', 'apartment' => 'Apartment',
        'farmhouse' => 'Farmhouse', 'commercial' => 'Commercial',
    ][strtolower($p)] ?? Str::headline($p)) : null;
    $availabilityLabel = $availability ? ([
        'daily' => 'Open daily', 'weekends' => 'Weekends only', 'on_demand' => 'By appointment',
    ][$availability] ?? Str::headline($availability)) : null;
    $hours = \App\Support\ListingHours::range($attr('opens_at'), $attr('closes_at'));
    $sqft  = $areaSqft ? number_format((float) $areaSqft) . ' sq ft' : null;
    $name  = \App\Support\ListingName::short($listing->title);

    $badges = array_values(array_filter([
        $listing->is_verified ? ['icon' => 'verified', 'label' => 'Verified'] : null,
        $typeLabel ? ['icon' => $isBusiness ? 'apartment' : 'home', 'label' => $typeLabel] : null,
        $listing->is_featured ? ['icon' => 'star', 'label' => 'Featured'] : null,
    ]));

    if ($isBusiness) {
        $chips = array_values(array_filter([
            $coverageArea      ? ['icon' => 'map', 'label' => $coverageArea] : null,
            $availabilityLabel ? ['icon' => 'event_available', 'label' => $availabilityLabel] : null,
            $hours             ? ['icon' => 'schedule', 'label' => $hours] : null,
        ]));
        $facts = array_values(array_filter([
            $coverageArea      ? ['icon' => 'map', 'label' => 'Works in', 'value' => $coverageArea] : null,
            $experience        ? ['icon' => 'workspace_premium', 'label' => 'Experience', 'value' => $experience] : null,
            $availabilityLabel ? ['icon' => 'event_available', 'label' => 'Availability', 'value' => $availabilityLabel] : null,
            $hours             ? ['icon' => 'schedule', 'label' => 'Office hours', 'value' => $hours] : null,
        ]));
    } else {
        $chips = array_values(array_filter([
            $propertyLabel      ? ['icon' => 'villa', 'label' => $propertyLabel] : null,
            $sqft               ? ['icon' => 'square_foot', 'label' => $sqft] : null,
            $constructionStatus ? ['icon' => 'construction', 'label' => $constructionStatus] : null,
            $facing             ? ['icon' => 'explore', 'label' => $facing . ' facing'] : null,
            $reraNumber         ? ['icon' => 'verified', 'label' => 'RERA ' . $reraNumber] : null,
        ]));
        $facts = array_values(array_filter([
            $typeLabel          ? ['icon' => 'sell', 'label' => 'Listing', 'value' => $typeLabel] : null,
            $propertyLabel      ? ['icon' => 'villa', 'label' => 'Property type', 'value' => $propertyLabel] : null,
            $sqft               ? ['icon' => 'square_foot', 'label' => 'Area', 'value' => $sqft] : null,
            $facing             ? ['icon' => 'explore', 'label' => 'Facing', 'value' => $facing] : null,
            $constructionStatus ? ['icon' => 'construction', 'label' => 'Construction', 'value' => $constructionStatus] : null,
            $reraNumber         ? ['icon' => 'verified', 'label' => 'MahaRERA no.', 'value' => $reraNumber] : null,
        ]));
    }

    $talkLabel = $isBusiness ? 'Talk to ' . $name : 'Ask about this property';
    $waIntent  = $isBusiness ? 'I would like a quote for my project.' : 'I am interested in this property and would like to visit.';

    $blocks = [
        ['id' => 'at-a-glance', 'label' => 'At a glance', 'view' => 'listing.partials.page._facts', 'show' => (bool) $facts],
        ['id' => 'about', 'label' => 'About', 'view' => 'listing.partials.page._about', 'show' => (bool) $listing->description,
         'with' => ['aboutHeading' => $isBusiness ? 'About this business' : 'About this property']],
        ['id' => 'features', 'label' => $isBusiness ? 'Services' : 'Features', 'view' => 'listing.partials.page._features', 'show' => $listing->amenities->isNotEmpty(),
         'with' => ['featuresHeading' => $isBusiness ? 'What they offer' : 'Features']],
        ['id' => 'location', 'label' => 'Location', 'view' => 'listing.partials.page._location'],
        ['id' => 'guest-reviews', 'label' => 'Reviews', 'view' => 'listing.partials.page._reviews'],
        ['id' => 'faqs', 'label' => "FAQ's", 'view' => 'listing.partials.page._faqs'],
    ];

    // Side card and phone bar.
    if ($isBusiness) {
        $cardTitle = 'Get a free quote';
        $cardSubtitle = "Tell {$name} about your plot or project.";
        $messagePlaceholder = 'What are you planning? Plot size, location, budget… *';
        $ctaLabel = 'Get Quote';
        $barLabel = 'Free quote';
        $barCta = 'Get Quote';
    } else {
        $cardPrice = $listing->price;
        $cardPriceNote = ($listing->price && $areaSqft && (float) $areaSqft > 0)
            ? '≈ ₹' . number_format(round($listing->price / (float) $areaSqft)) . ' per sq ft' : null;
        $cardTitle = 'Price on request';
        $cardSubtitle = $typeLabel;
        $formDates = 'single';
        $dateLabel = 'Preferred visit date';
        $ctaLabel = 'Schedule a Visit';
        $cardNote = 'The owner will confirm the visit and contact you directly.';
        $barPrice = $listing->price;
        $barLabel = 'Price on request';
        $barCta = 'Schedule Visit';
    }
@endphp

@include('listing.partials.page._layout')
