---
name: add-eat-listing
description: Add a premium restaurant, cafe or bar in Alibaug to helloalibaug.com's Eat section, one business at a time: check it is premium, research public facts, pick the business's own Instagram posts, write a seed script, add it locally, check it on a phone-sized screen, publish to live with the user's OK, and the server then emails the business an invite to claim or remove it. Use when the user asks to add, list or onboard an eatery, restaurant, cafe or bar on Hello Alibaug.
---

# Add an Eat listing to Hello Alibaug

Hello Alibaug is a directory of **premium** Alibaug businesses only. A listing exists to send guests straight to the business (call, WhatsApp, directions, Zomato), not to take bookings for them. We add the listing ourselves from public facts, then invite the owner to claim it.

Worked example: Boardwalk by Flamboyante, live at `/eat/boardwalk-by-flamboyante-mandwa-jetty`. Its seed script is `storage/app/listing-seeds/boardwalk-by-flamboyante.php`; the template beside this file is a cleaned-up copy.

## 1. Check it is premium (before any research beyond this)

Recommend yes or no to the user, with reasons, and wait for their choice. A good candidate has most of these:

- strong, sustained ratings: about 4.2+ on Google and/or Zomato with hundreds of reviews, not a handful
- a reason to go that a visitor would recognise: location (beach, jetty, sea view, farm), a known chef or brand, a signature dish, an occasion venue
- open and trading now: recent reviews and Instagram posts (within the last 2–3 months)
- an active Instagram account run by the business itself (needed for photos, see step 3)
- a working public phone number

Skip chains/franchise outlets with nothing local about them, places with recent "closed" or hygiene complaints, and anything we would not happily send a friend to. Check it is not already listed: `Listing::where('title', 'like', '%name%')->get()` locally and on live.

Confirm it really belongs in Eat using the `listing-categories` skill (for example, a private chef who cooks at villas is Services, a resort with a restaurant is Stay). If it belongs elsewhere, tell the user which category and why before going further. In the seed script, look the category up by slug (`Category::where('slug', 'eat')->value('id')`) rather than hard-coding the id.

## 2. Research the facts

Use several public sources and cross-check: Zomato, Google Maps, Tripadvisor, District, Curly Tales, LBB, the business's own site and Instagram bio. Record which sources you used in the seed file's header comment. Collect:

| Field | Notes |
|---|---|
| title | `Name, Locality` (e.g. `Boardwalk by Flamboyante, Mandwa Jetty`). The slug is made from it. |
| area_id | 1 Mandwa, 2 Kihim, 3 Alibaug Town, 4 Awas, 5 Nagaon, 6 Varsoli, 7 Zirad, 8 Kashid, 9 Sasawane, 10 Dhokawade. Re-check: `Area::pluck('name','id')`. |
| phone | as published, e.g. `+91 97692 06677`. Required: it is the main call to action. |
| whatsapp | 10 digits, no `+91` (the page adds `91`). Only if the business publishes it. |
| email, website | only if published by the business. |
| address | short street/landmark line. |
| latitude/longitude | from Google Maps or OpenStreetMap. Say in a comment if approximate. |
| price | average cost for two in rupees (also `avg_cost_for_two`). |
| hours | `opens_at` / `closes_at` as `HH:MM` 24h; `closed_on` comma list of `mon..sun` if any. |

If two sources disagree (hours, price, phone), use the most recent and tell the user.

## 3. Pick Instagram posts (our photos)

We do **not** copy or upload the business's photos. We show their own posts through Instagram's official embed, which keeps credit and links back to them.

- Only posts by the business's own account; never a blogger's or a visitor's.
- 3–4 posts, recent, showing the place, food, drinks and view. Best first.
- URLs like `https://www.instagram.com/p/CODE/` or `/reel/CODE/`. `Listing::instagramEmbeds()` drops anything else (max 8).
- Open each `https://www.instagram.com/p/CODE/embed/captioned/` to check it still loads.

## 4. Write the description

Three short paragraphs, plain and specific, about 150–220 words, in our own words (never copy review text):
1. where it is and why people go;
2. the food and what to order (name 2–3 dishes);
3. "Good to know": price for two, booking advice, seating tip, how it fits a trip.

No made-up claims, awards or quotes. No "best in Alibaug" unless a source says so.

## 5. Eat attributes: allowed values

Values not in these lists are not shown on the page. The source of truth is the Eat section of `resources/views/admin/listings/edit.blade.php`; re-read it if a value seems missing.

- `cuisine` (one): malvani, konkan, aagri, koli, seafood, fish_thali, farm_to_table, fusion, indian, continental, cafe, multi_cuisine, chinese, italian, beach_shack
- `food_type`: veg | both
- `reservation_policy`: required | recommended | not_needed
- `dining_options` (comma list): dine_in, takeaway, delivery, outdoor_seating, live_counter, private_dining
- `dining_facilities` (comma list): pet_friendly, kid_friendly, wheelchair_accessible, wifi_available, live_music, air_conditioned, alcohol_served, rooftop, sea_view, garden_seating
- `dietary_options` (comma list): veg_options, vegan_options, jain_options, halal_options, gluten_free, nut_free
- `payment_methods` (comma list): cash, card, online
- `specialty` (comma list): fish_thali, a_la_carte, seafood_platter, malvani_thali, farm_dining, tasting_menu, beach_shack, khanawal
- `dining_vibe` (comma list): romantic, family_casual, beachfront, garden, heritage, lively_bar, bohemian, fine_dining
- `must_try_dishes`: comma-separated free text
- `available_on` (comma list) plus a matching URL key for each: zomato → `zomato_url`, swiggy → `swiggy_url`, magicpin → `magicpin_url`, dineout → `dineout_url`, eazydiner → `eazydiner_url`, google → `google_url`
- `instagram_handle` (no @), `instagram_posts` (one URL per line)
- amenities (ids, synced): 4 AC, 6 Beach View, 7 Free Parking, 12 Garden, 14 Sea View. Re-check: `DB::table('amenities')->pluck('name','id')`.

## 6. Seed script and local check

1. Copy `seed-template.php` (next to this file) to `storage/app/listing-seeds/<slug>.php` (gitignored, never committed) and fill it in. It is idempotent: it exits if the title already exists.
2. Local MySQL runs on port 3307; start it if needed. Then run `php artisan tinker storage/app/listing-seeds/<slug>.php`.
3. With `php artisan serve` running, open `http://127.0.0.1:8000/eat/<slug>` in the built-in browser and check:
   - desktop: details, the "Contact the restaurant" card, Instagram posts below "About", map pin.
   - **phone (375×812 preset)**: run this; it must print `OK`, then reset the viewport to desktop.
     ```js
     (()=>{const W=innerWidth,sw=document.documentElement.scrollWidth,bad=[];for(const el of document.body.querySelectorAll('*')){const r=el.getBoundingClientRect();if(r.right>W+1&&r.width>0){let a=el.parentElement,c=false;while(a&&a!==document.body){if(/(auto|scroll|hidden|clip)/.test(getComputedStyle(a).overflowX)){c=true;break}a=a.parentElement}if(!c)bad.push(el.tagName)}}return 'sw='+sw+(bad.length?' BAD '+bad.length:' OK')})()
     ```
   - the claim link `/claim/<slug>` shows (admin-created, unverified listings are claimable).

## 7. Publish to live (ask the user first)

Writing to the live database needs the user's explicit OK in chat, every time. Show them the local page and the facts, then ask. On yes:

```bash
scp -i ~/.ssh/hostinger_helloalibaug -P 65002 storage/app/listing-seeds/<slug>.php \
  u223558032@76.13.35.82:domains/helloalibaug.com/public_html/storage/app/listing-seeds/
ssh -i ~/.ssh/hostinger_helloalibaug -p 65002 u223558032@76.13.35.82 \
  'cd domains/helloalibaug.com/public_html && /opt/alt/php83/usr/bin/php artisan tinker storage/app/listing-seeds/<slug>.php'
```

The script looks up the admin by `owner@helloalibaug.com`; on live check that this user exists first. Then open `https://helloalibaug.com/eat/<slug>` at desktop and phone width and run the same overflow check.

## 8. Claim invite email (sent automatically)

The server emails the "claim or remove your listing" invite **by itself** from listings@helloalibaug.com. Every 10 minutes `listings:send-invites` picks up each live listing that the team added, nobody has claimed yet, has a business email, and has never been invited. There's a daily limit (`LISTINGS_INVITE_DAILY_LIMIT`, default 40); anything over it goes out the next day. So publishing the listing in step 7 **is** what sends the invite. Do not send it yourself.

- Set `email` in the seed script only to the business's **own published** address (their website, Instagram bio, Google profile or Zomato page), and say where you found it in a comment. Never guess one (no info@ for a domain that doesn't show it). If no address is published, leave `email` out: no invite goes, and tell the user so they can add the email later in admin.
- Mention in step 7's request for the go-ahead that publishing will email that address within about 10 minutes.
- After publishing, check it went: `php artisan listings:send-invites --dry-run` on live (should no longer list it), or the **Claim invite** card on the listing's admin edit page, which shows the ref, the time sent and any send error.
- The email links to the page and to `/claim/<slug>`, and lets them remove it by replying "remove" or by a link. A clear removal reply from that address, or the link, hides the listing (status `rejected`, nothing deleted) and alerts admins. Other replies are flagged to admins to read in the listings@ mailbox.
- A failed send is shown on the card and isn't retried automatically. The admin can resend from the card, or run `php artisan listings:send-invites <slug>` (`--email=` to use another address).

## 9. Report to the user

Give the live link, the claim link, sources used, anything approximate or unconfirmed (map pin, hours, email), and the email address the claim invite will go to automatically, with where you found it (or that there is none).
