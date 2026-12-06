---
name: listing-categories
description: Rules for putting a Hello Alibaug listing in the right category (Stay, Eat, Events, Explore, Services, Real Estate) and setting its type attribute. Use before adding any new listing, when approving an owner-submitted listing, and whenever a listing's category or type is questioned or changed.
---

# Choosing a listing's category

Every listing has exactly one category, and the category decides its URL (`/<category>/<slug>`), its page layout and which search filter finds it. A wrong category means visitors never find it. Decide the category **before** writing the seed script, and state your choice with a one-line reason in your report to the user.

## The one question

**What does a visitor come to this business for?** Pick the category of the main thing it sells, which is the thing its own website, Instagram bio and Google Maps category lead with. If a business does two things, the one that brings most of its customers wins. Do not pick a category just because the page layout looks nicer.

## The six categories (live ids)

| id | slug | It is for | Examples | Not this |
|---|---|---|---|---|
| 1 | `stay` | Places you sleep overnight, booked by the night or weekend | villas, homestays, resorts, cottages, boutique hotels, glamping and eco camps | a villa **for sale or monthly rent** → Real Estate |
| 2 | `eat` | Food and drink is the product; you go there or order its food | restaurants, cafes, bars, beach shacks, bakeries, farm dining, catering brands | a **private chef** who cooks in your villa → Services |
| 3 | `events` | Venues and organisers whose main business is occasions | wedding venues, banquet lawns, party venues, corporate offsite venues, event planners, retreat organisers | a resort that also hosts weddings → Stay, unless it markets itself mainly as a venue |
| 4 | `explore` | Things to do and places to see | water sports, treks, fort and heritage tours, beach activities, boat rides, yoga or wellness sessions, attractions | a **guide you hire for the day** → Services |
| 5 | `services` | People you hire for your trip or your holiday home | taxis, ferry and speedboat transfers, private chefs, housekeeping, photographers, tour guides, spa and massage at home | anything about building, buying or fitting out a property → Real Estate |
| 6 | `real-estate` | Buying, selling, long-term renting or building property | a plot or villa for sale, long lease, developers, builders, construction consultants, brokers, architects, villa interiors and turnkey fit-out | holiday rentals by the night → Stay |

## Borderline cases (decided)

- **Rental by the night vs. by the month:** nightly or weekend → Stay; monthly or longer → Real Estate (`listing_type=rent` or `lease`).
- **Resort with a restaurant, spa and lawn:** Stay. A restaurant there that has its own name, menu and Zomato page can get its own Eat listing.
- **Caterer:** a food brand people seek out (farm dining, catering menu) → Eat. A chef who comes to cook for you → Services, `service_type=chef`.
- **Water sports operator:** Explore. A **ferry or speedboat transfer** company → Services, `service_type=transport`.
- **Wellness:** a yoga class or retreat you attend → Explore (`activity_type=yoga`); a therapist who comes to your villa → Services (`spa`).
- **Developer, builder, construction consultant, interior or fit-out firm, architect, broker:** Real Estate with `listing_type=business`. This gives the business page (About, "Get Quote", photos lower down) instead of the property-for-sale page. Example: LandsWorthy Advisory, `/real-estate/landsworthy-advisory-dhokawade`.
- **Public places with no business behind them** (a beach, a fort, a temple): Explore. These suit Hello Alibaug only if the user asks; normally we list businesses.
- **Truly unsure:** tell the user the two candidates and why, recommend one, and wait for their choice before publishing.

## Set the type attribute too

The category alone is not enough: each one has a type attribute that drives filters and badges. Values outside these lists are not shown on the page. The source of truth is `resources/views/admin/listings/edit.blade.php`; re-read it if a value seems missing.

| Category | Attribute key | Allowed values |
|---|---|---|
| Stay | `property_type` | villa, apartment, cottage, resort, homestay |
| Eat | `cuisine` | malvani, konkan, aagri, koli, seafood, fish_thali, farm_to_table, fusion, indian, continental, cafe, multi_cuisine, chinese, italian, beach_shack (more Eat attributes: the `add-eat-listing` skill) |
| Events | `event_type` | wedding, corporate, party, workshop |
| Explore | `activity_type` | water_sports, trekking, heritage, beach, yoga |
| Services | `service_type` | transport, chef, cleaning, photography, tour_guide, spa |
| Real Estate | `listing_type` | sale, rent, lease, business; for sale/rent/lease also `re_property_type`: plot, villa, apartment, farmhouse, commercial |

If no type value fits (for example a Services business that is none of the six), leave the type empty, say so in the report, and suggest adding the value to the admin and owner forms rather than forcing a wrong one.

## In the seed script

```php
'category_id' => Category::where('slug', 'real-estate')->value('id'),   // look up by slug, never guess the id
// ...
ListingAttribute::updateOrCreate(['listing_id' => $listing->id, 'attribute_key' => 'listing_type'], ['attribute_value' => 'business']);
```

## Checks before publishing

1. The local page opens at `/<category-slug>/<slug>` and shows the layout for its category (for example Eat: "Contact the restaurant"; Real Estate business: "About this business" and "Get Quote"; Real Estate property: "Schedule a Visit").
2. The listing appears when you filter search by its category.
3. If you moved an existing listing, the old URL returns a 301 to the new one (this is automatic) and the claim link `/claim/<slug>` still works.

## Owner-submitted listings

Owners pick their own category on the dashboard. When reviewing one for approval, apply the same rules; if the category is wrong, fix it (and the type) before approving and tell the user what you changed.

## Page layout per category

Each category has its own page layout, based on how people expect that kind of listing to look: which key facts show, the order of sections, and the main button. See `docs/listing-layouts.md`. The type attribute and the fields that layout uses (for example guests and bedrooms for Stay, cost for two and hours for Eat) are what fill the page, so set them in every seed script.
