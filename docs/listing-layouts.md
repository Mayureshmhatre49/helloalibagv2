# Listing page layouts

How each kind of listing page is laid out, and why. Based on research in December 2026 into the sites people already use for each kind of listing:

| Kind | Sites studied |
|---|---|
| Stay | Airbnb, StayVista, Booking.com |
| Eat | Zomato, Google Maps, District |
| Events | WedMeGood, WeddingWire |
| Explore | GetYourGuide, Klook, Thrillophilia |
| Services | Urban Company, Thumbtack, Justdial |
| Real estate | 99acres, MagicBricks, Housing.com, Houzz |

We also drew on usability research from Baymard and Nielsen Norman Group. Hello Alibaug never takes bookings or payments. Every page exists to get the visitor talking to the business by WhatsApp, a call, an enquiry or directions.

## Same on every page

Templates: `resources/views/listing/categories/<slug>.blade.php`. Shared pieces: `resources/views/listing/partials/page/`.

- **Photos first.**
  - Desktop: a mosaic of one large photo with up to four beside it, badges on top, and a "View all N photos" button.
  - Phone: a swipeable carousel with a 1/N counter that never auto-advances.
- **Sticky section menu** under the site header. It highlights the section on screen. Its offset follows the header's real height, which changes with screen width.
- **Overview.**
  - The title, the area, and the rating linked to reviews.
  - Key-fact chips: the 4 to 6 facts people check first for this kind of listing.
  - Up to five highlight icons, taken from the listing's amenities.
  - A "Talk to …" strip with Call and WhatsApp buttons.
- **Contact.**
  - Desktop: a sticky card on the right with the price or the main fact, a short form fitted to the type, and Call/WhatsApp buttons.
  - Phone: a fixed bottom bar with at most three actions.
- **Location:** a map, plus a link to Google when the listing has one. **Reviews:** a summary and the list. **FAQ:** questions generated for each type by `App\Services\ListingFaqService`.
- **WhatsApp messages** arrive pre-filled with "I found … on Hello Alibaug" and what the visitor wants, such as dates, guests or a quote.

## Each type

| Type | Key facts (chips) | Section order | Main action |
|---|---|---|---|
| **Stay** | property type, guests, bedrooms, bathrooms, check-in/out | Overview · Amenities · About · Stay rules · Location · Reviews · FAQ | "Check availability": dates and guests, or WhatsApp |
| **Eat** | open now or closed, today's hours, cuisine, cost for two, veg or non-veg | Overview (with Directions, Call, WhatsApp) · Menu · Order and book · About · Dining info · Location · Reviews · FAQ | Directions and Call. Order or reserve through the platforms the restaurant uses |
| **Events** | event type, capacity, indoor or outdoor, catering policy | Overview · Venue details · About · Facilities · Location · Reviews · FAQ | "Check availability": event date and guest count |
| **Explore** | activity, duration, difficulty, group size, price per person | Overview · At a glance · About · What's included · Things to know · Meeting point · Reviews · FAQ | "Request to book": date and people |
| **Services** | service, area covered, availability, experience | Overview · Reviews (people hire on reviews first) · About · What you get · Area covered · FAQ | "Get a quote": date and details |
| **Real estate: property** | for sale/rent/lease, property type, area in sq ft, construction status, facing; RERA number when there is one | Overview · At a glance · About · Features · Location · Reviews · FAQ | "Schedule a visit" |
| **Real estate: business** | where they work, availability, office hours | Overview · At a glance · About · What they offer · Location · Reviews · FAQ | "Get a free quote" |

## What users dislike (avoid)

- Hiding the price when we know it. Show "Price on request" only when there truly is none.
- A vague location, or no map.
- Hours, phone number or key rules buried low on the page, or shown only inside the photo carousel.
- Made-up claims in generated text, such as "replies within 24 hours" or "kept up to date by the host" on a page the business hasn't claimed.
- Stock photos, or a single photo with no "view all".

## Fields we don't collect yet

These would make the pages better. Each would be new admin and owner form fields.

| Type | Fields |
|---|---|
| Stay | bedroom-by-bedroom details; meals and cook charges; house rules (music, pets, guest limit); weekday vs weekend price |
| Events | price per plate for veg and non-veg; separate spaces with their capacities; alcohol and outside-decor rules |
| Explore | what's included and not included; meeting point; minimum age; season (water sports stop June to September) |
| Services | price list, such as jetty-to-Nagaon transfer fares |
| Real estate | built-up vs plot area; BHK; possession date; floor plan; NA or title status. For businesses: a projects list with each project's RERA number |
