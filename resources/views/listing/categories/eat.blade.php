{{--
    Eat: restaurants, cafes, bars, beach shacks. Layout rules: docs/listing-layouts.md.
    Diners check first whether it is open now, today's hours, cuisine, cost for two
    and veg / non-veg, then want Directions, Call or the menu. No booking form:
    they contact the restaurant directly. Included from show.blade.php.
    Available: $listing, $avgRating, $reviewCount, $catSlug, $priceLabel,
               $relatedListings, $recentlyViewed, $dynAttrs.
--}}

@php
    $eatAttrs       = $listing->listingAttributes->pluck('attribute_value', 'attribute_key');

    // Quick-glance bar attributes
    $opensAt        = $eatAttrs->get('opens_at', '');
    $closesAt       = $eatAttrs->get('closes_at', '');
    $avgCostForTwo  = $eatAttrs->get('avg_cost_for_two', '');
    $cuisineRaw     = $eatAttrs->get('cuisine', '');
    $foodType       = $eatAttrs->get('food_type', '');

    $cuisineLabels  = ['malvani'=>'Malvani','konkan'=>'Konkan / Coastal','aagri'=>'Aagri','koli'=>'Koli','seafood'=>'Seafood Specialist','fish_thali'=>'Fish Thali House','farm_to_table'=>'Farm-to-Table','fusion'=>'Fusion / Modern','indian'=>'Indian','coastal'=>'Coastal / Konkan','continental'=>'Continental','cafe'=>'Cafe / Bakery','multi_cuisine'=>'Multi-Cuisine','chinese'=>'Chinese','italian'=>'Italian','beach_shack'=>'Beach Shack'];
    $foodTypeLabels = ['veg'=>'Pure Veg','non-veg'=>'Non-Veg','both'=>'Veg & Non-Veg'];
    $cuisine        = $cuisineLabels[$cuisineRaw] ?? ucwords(str_replace('_', ' ', $cuisineRaw));

    // Format hours string
    $hoursDisplay = '';
    if ($opensAt && $closesAt) {
        try {
            $hoursDisplay = \Carbon\Carbon::createFromFormat('H:i', $opensAt)->format('g:i A')
                          . ' – '
                          . \Carbon\Carbon::createFromFormat('H:i', $closesAt)->format('g:i A');
        } catch (\Exception $e) {
            $hoursDisplay = $opensAt . ' – ' . $closesAt;
        }
    }

    // Dining Info Panel data
    $specialties    = array_filter(explode(',', $eatAttrs->get('specialty', '')));
    $vibes          = array_filter(explode(',', $eatAttrs->get('dining_vibe', '')));
    $specialtyLabels= ['fish_thali'=>'Fish Thali','a_la_carte'=>'A La Carte','seafood_platter'=>'Seafood Platter','malvani_thali'=>'Malvani Thali','farm_dining'=>'Farm Dining','tasting_menu'=>'Tasting Menu','beach_shack'=>'Beach Shack','khanawal'=>'Khanawal'];
    $vibeLabels     = ['romantic'=>['favorite','Romantic'],'family_casual'=>['family_restroom','Family Casual'],'beachfront'=>['beach_access','Beachfront'],'garden'=>['park','Garden / Outdoor'],'heritage'=>['account_balance','Heritage'],'lively_bar'=>['local_bar','Lively Bar'],'bohemian'=>['palette','Bohemian'],'fine_dining'=>['hotel_class','Fine Dining']];
    $diningOpts     = array_filter(explode(',', $eatAttrs->get('dining_options', '')));
    $diningFacil    = array_filter(explode(',', $eatAttrs->get('dining_facilities', '')));
    $dietaryOpts    = array_filter(explode(',', $eatAttrs->get('dietary_options', '')));
    $paymentMethods = array_filter(explode(',', $eatAttrs->get('payment_methods', '')));
    $closedOn       = array_filter(explode(',', $eatAttrs->get('closed_on', '')));
    $mustTry        = $eatAttrs->get('must_try_dishes', '');
    $resvPolicy     = $eatAttrs->get('reservation_policy', '');
    $zomatoUrl      = $eatAttrs->get('zomato_url', '');
    $swiggyUrl      = $eatAttrs->get('swiggy_url', '');
    $magicpinUrl    = $eatAttrs->get('magicpin_url', '');
    $instaHandle    = $eatAttrs->get('instagram_handle', '');

    // Available On platforms
    $availableOn    = array_filter(explode(',', $eatAttrs->get('available_on', '')));
    $dineoutUrl     = $eatAttrs->get('dineout_url', '');
    $eazyDinerUrl   = $eatAttrs->get('eazydiner_url', '');
    $googleUrl      = $eatAttrs->get('google_url', '');

    $platformDefs = [
        'zomato'    => ['label'=>'Zomato',    'color'=>'#E23744', 'bg'=>'#FEF2F2', 'text'=>'#B91C1C', 'url_key'=>'zomato_url',    'desc'=>'Menu & Reviews'],
        'swiggy'    => ['label'=>'Swiggy',    'color'=>'#FC8019', 'bg'=>'#FFF7ED', 'text'=>'#C2410C', 'url_key'=>'swiggy_url',    'desc'=>'Food Delivery'],
        'magicpin'  => ['label'=>'Magicpin',  'color'=>'#E91E8C', 'bg'=>'#FDF2F8', 'text'=>'#BE185D', 'url_key'=>'magicpin_url',  'desc'=>'Offers & Discovery'],
        'dineout'   => ['label'=>'Dineout',   'color'=>'#C0392B', 'bg'=>'#FFF5F5', 'text'=>'#991B1B', 'url_key'=>'dineout_url',   'desc'=>'Table Reservations'],
        'eazydiner' => ['label'=>'EazyDiner', 'color'=>'#FF5A5F', 'bg'=>'#FFF5F5', 'text'=>'#BE123C', 'url_key'=>'eazydiner_url', 'desc'=>'Reserve & Earn'],
        'google'    => ['label'=>'Google',    'color'=>'#4285F4', 'bg'=>'#EFF6FF', 'text'=>'#1D4ED8', 'url_key'=>'google_url',    'desc'=>'Google Maps'],
    ];

    $urlMap = ['zomato_url'=>$zomatoUrl,'swiggy_url'=>$swiggyUrl,'magicpin_url'=>$magicpinUrl,'dineout_url'=>$dineoutUrl,'eazydiner_url'=>$eazyDinerUrl,'google_url'=>$googleUrl];
    $activePlatforms = array_filter($availableOn, fn($k) => isset($platformDefs[$k]));
    $hasPlatformSection = count($activePlatforms) > 0;

    $hasDiningPanel = count($diningOpts) || count($diningFacil) || count($dietaryOpts)
                   || count($paymentMethods) || count($closedOn) || count($specialties)
                   || count($vibes) || $mustTry || $resvPolicy || $zomatoUrl || $swiggyUrl
                   || $opensAt || $magicpinUrl || $instaHandle || $hasPlatformSection;

    $diningOptLabels = [
        'dine_in'         => ['restaurant',      'Dine In'],
        'takeaway'        => ['takeout_dining',   'Takeaway'],
        'delivery'        => ['delivery_dining',  'Delivery'],
        'outdoor_seating' => ['deck',             'Outdoor Seating'],
        'live_counter'    => ['storefront',       'Live Counter'],
        'private_dining'  => ['meeting_room',     'Private Dining'],
    ];
    $facilityLabels = [
        'pet_friendly'         => ['pets',          'Pet Friendly'],
        'kid_friendly'         => ['child_care',     'Kid Friendly'],
        'wheelchair_accessible'=> ['accessible',     'Wheelchair OK'],
        'wifi_available'       => ['wifi',           'Free WiFi'],
        'live_music'           => ['music_note',     'Live Music'],
        'air_conditioned'      => ['ac_unit',        'Air Conditioned'],
        'alcohol_served'       => ['local_bar',      'Alcohol Served'],
        'rooftop'              => ['roofing',        'Rooftop'],
        'sea_view'             => ['waves',          'Sea View'],
        'garden_seating'       => ['park',           'Garden Seating'],
    ];
    $dietaryLabels = [
        'veg_options'    => ['eco',              'Veg Options'],
        'vegan_options'  => ['spa',              'Vegan'],
        'jain_options'   => ['self_improvement', 'Jain'],
        'halal_options'  => ['verified',         'Halal'],
        'gluten_free'    => ['grain',            'Gluten Free'],
        'nut_free'       => ['no_food',          'Nut Free'],
    ];
    $paymentLabels = [
        'cash'   => ['payments',   'Cash'],
        'card'   => ['credit_card','Card'],
        'upi'    => ['qr_code_2',  'UPI'],
        'online' => ['smartphone', 'Online'],
    ];
    $resvLabels = [
        'required'    => 'Reservation Required',
        'recommended' => 'Recommended',
        'not_needed'  => 'Walk-ins Welcome',
    ];
    $dayLabels = [
        'mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed',
        'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun',
    ];

    // Build Google Maps directions URL
    $mapsQuery    = implode(', ', array_filter([$listing->address, $listing->area?->name, 'Alibaug, Maharashtra, India']));
    $mapsUrl      = 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($mapsQuery);
    $hasPlatforms = $zomatoUrl || $swiggyUrl || $magicpinUrl;

    // Menu photos
    $menuPhotos   = $listing->images->filter(fn($i) => ($i->image_type ?? 'gallery') === 'menu')->values();

    // Quick action platforms (ordered by priority: delivery first, then reservations)
    $quickPlatformOrder = ['swiggy', 'zomato', 'eazydiner', 'dineout', 'magicpin', 'google'];
    $quickPlatformActions = ['swiggy'=>'Order','zomato'=>'Order','eazydiner'=>'Reserve','dineout'=>'Reserve','magicpin'=>'Offers','google'=>'Maps'];

    // Open now / closed, in Indian time, honouring closed days.
    $status = \App\Support\ListingHours::status($opensAt ?: null, $closesAt ?: null, $closedOn);

    $badges = array_values(array_filter([
        $listing->is_verified ? ['icon' => 'verified', 'label' => 'Verified'] : null,
        $foodType === 'veg' ? ['icon' => 'eco', 'label' => 'Pure Veg'] : null,
    ]));

    $chips = array_values(array_filter([
        $cuisine ? ['icon' => 'restaurant', 'label' => $cuisine] : null,
        $avgCostForTwo ? ['icon' => 'currency_rupee', 'label' => '₹' . number_format((float) $avgCostForTwo) . ' for two'] : null,
        $foodType ? ['icon' => $foodType === 'veg' ? 'eco' : 'set_meal', 'label' => $foodTypeLabels[$foodType] ?? Str::headline($foodType)] : null,
        $hoursDisplay ? ['icon' => 'schedule', 'label' => $hoursDisplay] : null,
        in_array('alcohol_served', $diningFacil) ? ['icon' => 'local_bar', 'label' => 'Serves alcohol'] : null,
    ]));
    $statusLine = $status;

    $talkLabel = null; // the Directions / Call / WhatsApp row below does this job
    $waIntent  = 'I would like to book a table for __ people on __.';
    $overviewExtra = 'listing.categories.eat._actions';
    $showHighlights = false; // facilities appear in Dining info instead

    $blocks = [
        ['id' => 'menu', 'label' => 'Menu', 'view' => 'listing.categories.eat._menu', 'show' => $menuPhotos->count() > 0],
        ['id' => 'order-book', 'label' => 'Order & book', 'view' => 'listing.categories.eat._platforms', 'show' => $hasPlatformSection || (bool) $instaHandle],
        ['id' => 'about', 'label' => 'About', 'view' => 'listing.partials.page._about', 'show' => (bool) $listing->description,
         'with' => ['aboutHeading' => 'About the restaurant']],
        ['id' => 'photos', 'label' => 'Photos', 'view' => 'listing.categories.eat._instagram', 'show' => count($listing->instagramEmbeds()) > 0],
        ['id' => 'dining-info', 'label' => 'Dining info', 'view' => 'listing.categories.eat._dining', 'show' => (bool) $hasDiningPanel],
        ['id' => 'features', 'label' => 'Facilities', 'view' => 'listing.partials.page._features', 'show' => $listing->amenities->isNotEmpty(),
         'with' => ['featuresHeading' => 'Facilities']],
        ['id' => 'location', 'label' => 'Location', 'view' => 'listing.partials.page._location'],
        ['id' => 'guest-reviews', 'label' => 'Reviews', 'view' => 'listing.partials.page._reviews'],
        ['id' => 'faqs', 'label' => "FAQ's", 'view' => 'listing.partials.page._faqs'],
    ];

    $cardView   = 'listing.categories.eat._card';
    $instagramInGallery = false; // shown as its own Photos section
    $barLabel   = $avgCostForTwo ? '₹' . number_format((float) $avgCostForTwo) . ' for two' : ($status['text'] ?? '');
    $barCta     = 'Directions';
    $barCtaHref = $mapsUrl;
@endphp

@include('listing.partials.page._layout')
