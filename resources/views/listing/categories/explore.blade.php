{{--
  Explore: water sports, treks, fort and heritage tours, beach activities, wellness.
  Layout rules: docs/listing-layouts.md. People first check what it is, how long it
  takes, how hard it is, the price per person, and what to know before going (age,
  season, what to bring). Included from listing/show.blade.php.
--}}
@php
    $attr = fn (string $key) => $listing->listingAttributes->where('attribute_key', $key)->first()?->attribute_value;

    $activityKey = $attr('activity_type');
    $activity = $activityKey ? ([
        'water_sports' => 'Water sports', 'trekking' => 'Trekking & hiking', 'heritage' => 'Heritage & forts',
        'beach' => 'Beach activity', 'yoga' => 'Yoga & wellness',
    ][$activityKey] ?? Str::headline($activityKey)) : null;
    $duration   = $attr('duration');
    $difficulty = ($v = $attr('difficulty')) ? ([
        'easy' => 'Easy, all ages', 'moderate' => 'Moderate', 'hard' => 'Challenging',
    ][$v] ?? Str::headline($v)) : null;
    $groupSize  = $attr('group_size');
    $price      = $listing->price ? '₹' . number_format((float) $listing->price) . ' per person' : null;

    $badges = array_values(array_filter([
        $listing->is_verified ? ['icon' => 'verified', 'label' => 'Verified'] : null,
        $activity ? ['icon' => 'hiking', 'label' => $activity] : null,
    ]));

    $chips = array_values(array_filter([
        $duration   ? ['icon' => 'schedule', 'label' => $duration] : null,
        $difficulty ? ['icon' => 'trending_up', 'label' => $difficulty] : null,
        $groupSize  ? ['icon' => 'groups', 'label' => $groupSize] : null,
        $price      ? ['icon' => 'payments', 'label' => $price] : null,
    ]));

    $facts = array_values(array_filter([
        $activity   ? ['icon' => 'hiking', 'label' => 'Activity', 'value' => $activity] : null,
        $duration   ? ['icon' => 'schedule', 'label' => 'Duration', 'value' => $duration] : null,
        $difficulty ? ['icon' => 'trending_up', 'label' => 'Difficulty', 'value' => $difficulty] : null,
        $groupSize  ? ['icon' => 'groups', 'label' => 'Group size', 'value' => $groupSize] : null,
        $price      ? ['icon' => 'payments', 'label' => 'Price', 'value' => $price] : null,
    ]));

    // Things to know: honest general guidance, only where it applies.
    $tips = array_values(array_filter([
        $activityKey === 'water_sports' ? 'Water sports in Alibaug usually stop for the monsoon, roughly June to September. Check before you travel.' : null,
        $activityKey === 'water_sports' ? 'Life jackets should be provided; ask the operator if you are not a confident swimmer.' : null,
        $activityKey === 'trekking' ? 'Wear proper shoes and carry water. Trails get slippery in the monsoon.' : null,
        $activityKey === 'heritage' ? 'Some sea forts can only be reached at low tide. Check tide timings on the day.' : null,
        $difficulty === 'Challenging' ? 'This one needs reasonable fitness. Ask about age or health limits before booking.' : null,
        'Confirm the meeting point, timings and what is included with the operator before you go.',
    ]));

    $talkLabel = 'Ask about slots and prices';
    $waIntent  = 'Is there a slot on __ for __ people?';

    $blocks = [
        ['id' => 'at-a-glance', 'label' => 'At a glance', 'view' => 'listing.partials.page._facts', 'show' => (bool) $facts],
        ['id' => 'about', 'label' => 'About', 'view' => 'listing.partials.page._about', 'show' => (bool) $listing->description,
         'with' => ['aboutHeading' => 'About this experience']],
        ['id' => 'features', 'label' => 'Included', 'view' => 'listing.partials.page._features', 'show' => $listing->amenities->isNotEmpty(),
         'with' => ['featuresHeading' => "What's included"]],
        ['id' => 'things-to-know', 'label' => 'Things to know', 'view' => 'listing.partials.page._tips', 'with' => ['tips' => $tips]],
        ['id' => 'location', 'label' => 'Meeting point', 'view' => 'listing.partials.page._location', 'with' => ['mapHeading' => 'Meeting point']],
        ['id' => 'guest-reviews', 'label' => 'Reviews', 'view' => 'listing.partials.page._reviews'],
        ['id' => 'faqs', 'label' => "FAQ's", 'view' => 'listing.partials.page._faqs'],
    ];

    $cardPrice     = $listing->price;
    $cardPriceUnit = 'per person';
    $cardPriceNote = 'Starting price. Group rates may be available.';
    $cardTitle     = 'Request to book';
    $cardSubtitle  = 'Share your date and group size; the operator confirms the slot.';
    $formDates     = 'single';
    $dateLabel     = 'Date';
    $guestsLabel   = 'People';
    $messagePlaceholder = 'Preferred time, ages of the group, any questions… *';
    $ctaLabel      = 'Request to book';
    $barPrice      = $listing->price;
    $barPriceUnit  = ' / person';
    $barLabel      = $duration ?: 'Ask for prices';
    $barCta        = 'Book';
@endphp

@include('listing.partials.page._layout')
