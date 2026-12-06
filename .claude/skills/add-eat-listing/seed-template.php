<?php
// One-off: create the "<NAME>" Eat listing. Run with
//   php artisan tinker storage/app/listing-seeds/<slug>.php
// Idempotent: does nothing if a listing with this title already exists.
// Facts from public sources (<list sources>), <Month Year>.

use App\Models\Listing;
use App\Models\ListingAttribute;
use App\Models\User;
use Illuminate\Support\Facades\DB;

$title = '<Name, Locality>';

if ($existing = Listing::where('title', $title)->first()) {
    echo "exists: #{$existing->id}\n";
    return;
}

$admin = User::where('email', 'owner@helloalibaug.com')->firstOrFail();

$description = <<<TXT
<Paragraph 1: where it is and why people go.>

<Paragraph 2: the food and what to order.>

<Paragraph 3: Good to know: price for two, booking advice, seating tip, how it fits a trip.>
TXT;

// Only keys and values listed in SKILL.md step 5. Delete lines you have no facts for.
$attributes = [
    'cuisine'            => 'multi_cuisine',
    'food_type'          => 'both',
    'avg_cost_for_two'   => '2000',
    'opens_at'           => '12:00',
    'closes_at'          => '23:00',
    // 'closed_on'       => 'mon',
    'must_try_dishes'    => 'Dish one, Dish two, Dish three',
    'reservation_policy' => 'recommended',
    'dining_options'     => 'dine_in',
    'dining_facilities'  => 'air_conditioned',
    'dietary_options'    => 'veg_options',
    'dining_vibe'        => 'family_casual',
    'available_on'       => 'zomato',
    'zomato_url'         => 'https://www.zomato.com/...',
    'instagram_handle'   => '<handle without @>',
    // The business's own posts only; shown via Instagram's official embed.
    'instagram_posts'    => implode("\n", [
        'https://www.instagram.com/p/<CODE>/',
        'https://www.instagram.com/reel/<CODE>/',
    ]),
];

$listing = DB::transaction(function () use ($title, $description, $attributes, $admin) {
    $listing = Listing::create([
        'title'       => $title,
        'category_id' => \App\Models\Category::where('slug', 'eat')->value('id'),   // Eat — see the listing-categories skill
        'area_id'     => 1,   // see SKILL.md for ids
        'description' => $description,
        'price'       => 2000, // cost for two
        'status'      => 'approved',
        'approved_by' => $admin->id,
        'approved_at' => now(),
        'created_by'  => $admin->id, // admin-created → claimable by the owner
        'address'     => '<street / landmark>',
        'phone'       => '+91 <number>',
        // 'whatsapp' => '<10 digits, no +91>',
        // 'email'    => '<the business's own published address; source: ...>', // gets the claim invite automatically
        // 'website'  => '<https://...>',
        'latitude'    => 18.0,
        'longitude'   => 72.0,
    ]);

    foreach ($attributes as $key => $value) {
        ListingAttribute::create(['listing_id' => $listing->id, 'attribute_key' => $key, 'attribute_value' => $value]);
    }

    $listing->amenities()->sync([4]); // amenity ids, see SKILL.md

    return $listing;
});

echo "created: #{$listing->id} /eat/{$listing->slug}\n";
