<?php

namespace App\Services;

use App\Models\Listing;

/**
 * Generates context-aware FAQs for a Listing.
 *
 * Each FAQ is an associative array with `q` (question) and `a` (answer).
 * Returned as an indexed array — order matters for both the visible
 * accordion and the FAQPage JSON-LD schema.
 */
class ListingFaqService
{
    // Approximate driving distances (km) from Alibaug-area centroids to Mandwa jetty.
    // Used to give "how far from Mumbai ferry" answers some specificity.
    private const array DISTANCE_FROM_MANDWA_KM = [
        'mandwa' => 1,
        'kihim' => 7,
        'sasawane' => 5,
        'awas' => 12,
        'zirad' => 10,
        'versoli' => 14,
        'alibaug-town' => 17,
        'nagaon' => 22,
        'dhokawade' => 25,
        'kashid' => 38,
    ];

    private const array CUISINE_LABELS = [
        'malvani' => 'Malvani', 'konkan' => 'Konkan / coastal', 'aagri' => 'Aagri', 'koli' => 'Koli',
        'seafood' => 'seafood', 'fish_thali' => 'fish thali', 'farm_to_table' => 'farm-to-table',
        'fusion' => 'fusion', 'indian' => 'Indian', 'continental' => 'continental', 'cafe' => 'cafe / bakery',
        'multi_cuisine' => 'multi-cuisine', 'chinese' => 'Chinese', 'italian' => 'Italian', 'beach_shack' => 'beach shack',
    ];

    public function forListing(Listing $listing): array
    {
        $listing->loadMissing(['amenities:id,name,icon', 'area:id,name,slug', 'category:id,name,slug']);

        $faqs = [];
        $faqs = array_merge($faqs, $this->categoryFaqs($listing));
        $faqs = array_merge($faqs, $this->amenityFaqs($listing));
        $faqs = array_merge($faqs, $this->locationFaqs($listing));
        $faqs = array_merge($faqs, $this->bookingFaqs($listing));

        // Cap at 8 — too many FAQs dilutes SEO and harms UX.
        return array_slice($faqs, 0, 8);
    }

    private function categoryFaqs(Listing $listing): array
    {
        $cat = $listing->category?->slug;
        $title = $this->shortName($listing);
        $attr = fn (string $key) => $listing->listingAttributes?->firstWhere('attribute_key', $key)?->attribute_value;
        $out = [];

        if ($cat === 'stay') {
            if ($listing->price) {
                $out[] = [
                    'q' => "How much does {$title} cost per night?",
                    'a' => 'It starts from ₹' . number_format((float) $listing->price, 0) . ' per night. Rates change with the season, the weekend and the size of your group, so confirm the final price with the host.',
                ];
            }
            $guests = $attr('guests') ?? $attr('max_guests');
            $bedrooms = $attr('bedrooms');
            if ($guests || $bedrooms) {
                $parts = [];
                if ($bedrooms) {
                    $parts[] = "{$bedrooms} bedroom" . ($bedrooms !== '1' ? 's' : '');
                }
                if ($guests) {
                    $parts[] = "room for up to {$guests} guests";
                }
                $out[] = [
                    'q' => "How many people can stay at {$title}?",
                    'a' => 'It has ' . implode(' and ', $parts) . '. For a larger group, ask the host directly.',
                ];
            }
        } elseif ($cat === 'eat') {
            $policy = $attr('reservation_policy');
            if ($policy) {
                $out[] = [
                    'q' => "Do I need to book a table at {$title}?",
                    'a' => match ($policy) {
                        'required' => 'Yes, booking ahead is required. Call or WhatsApp the restaurant to reserve.',
                        'recommended' => 'Booking ahead is recommended, especially on weekends and holidays. Call or WhatsApp the restaurant to reserve.',
                        default => 'Usually not; walk-ins are welcome. On busy weekends it is worth calling ahead.',
                    },
                ];
            }
            $cuisine = $attr('cuisine');
            if ($cuisine) {
                $label = self::CUISINE_LABELS[$cuisine] ?? ucwords(str_replace('_', ' ', $cuisine));
                $out[] = [
                    'q' => "What food does {$title} serve?",
                    'a' => "It is listed as {$label}. Menus change, so check the latest menu with the restaurant.",
                ];
            }
        } elseif ($cat === 'explore') {
            if ($listing->price) {
                $out[] = [
                    'q' => "How much does {$title} cost?",
                    'a' => 'From ₹' . number_format((float) $listing->price, 0) . ' per person. Ask the operator about group rates.',
                ];
            }
            if ($attr('activity_type') === 'water_sports') {
                $out[] = [
                    'q' => "Does {$title} run during the monsoon?",
                    'a' => 'Water sports in Alibaug usually stop for the monsoon, roughly June to September. Check with the operator before you travel.',
                ];
            }
        } elseif ($cat === 'events') {
            $capacity = $attr('max_capacity');
            if ($capacity) {
                $out[] = [
                    'q' => "How many guests can {$title} hold?",
                    'a' => "Up to {$capacity} guests. Seated and standing numbers can differ, so confirm with the venue for your event.",
                ];
            }
            $out[] = [
                'q' => "Is {$title} available on my date?",
                'a' => 'Send your event date and guest count with the form on this page. It goes straight to the venue, who will reply with availability and prices.',
            ];
        } elseif ($cat === 'services') {
            if ($coverage = $attr('coverage_area')) {
                $out[] = [
                    'q' => "Which areas does {$title} cover?",
                    'a' => "{$coverage}. Ask them directly if your place is further out.",
                ];
            }
        } elseif ($cat === 'real-estate') {
            if ($attr('listing_type') === 'business') {
                if ($coverage = $attr('coverage_area')) {
                    $out[] = [
                        'q' => "Where does {$title} work?",
                        'a' => "{$coverage}.",
                    ];
                }
                $out[] = [
                    'q' => "How do I get a quote from {$title}?",
                    'a' => 'Use the quote form on this page with your plot or project details, or call or WhatsApp them. Your request goes straight to the business.',
                ];
            } else {
                $status = $attr('construction_status');
                $out[] = [
                    'q' => "Is {$title} ready to move in?",
                    'a' => $status
                        ? "It is listed as: {$status}. Ask the owner or agent for the possession timeline and documents."
                        : 'Ask the owner or agent for the current status, possession timeline and documents.',
                ];
                if ($rera = $attr('rera_number')) {
                    $out[] = [
                        'q' => "Is {$title} registered with MahaRERA?",
                        'a' => "Its listed MahaRERA number is {$rera}. You can check it on the MahaRERA website.",
                    ];
                }
                if ($listing->price) {
                    $out[] = [
                        'q' => "What is the price of {$title}?",
                        'a' => 'It is listed at ₹' . number_format((float) $listing->price, 0) . '. Confirm the final price and payment terms with the owner or agent.',
                    ];
                }
            }
        }

        return $out;
    }

    private function amenityFaqs(Listing $listing): array
    {
        if ($listing->amenities->isEmpty()) {
            return [];
        }

        $amenityNames = $listing->amenities->pluck('name')->map(fn ($n) => strtolower($n))->all();
        $title = $this->shortName($listing);
        $out = [];

        if (\in_array('pool', $amenityNames, true)) {
            $out[] = [
                'q' => "Does {$title} have a swimming pool?",
                'a' => 'Yes, a pool is listed among its amenities. Ask about pool timings and depth if that matters for your group.',
            ];
        }

        if (\in_array('pet friendly', $amenityNames, true)) {
            $out[] = [
                'q' => "Is {$title} pet-friendly?",
                'a' => 'Yes, it is listed as pet-friendly. Mention your pet when you get in touch so they can prepare.',
            ];
        } elseif ($listing->category?->slug === 'stay') {
            $out[] = [
                'q' => "Are pets allowed at {$title}?",
                'a' => "Pets are not listed as a standard amenity here. If you'd like to bring a pet, please ask the host directly — some properties allow it by arrangement.",
            ];
        }

        if (\in_array('free parking', $amenityNames, true)) {
            $out[] = [
                'q' => "Is parking available at {$title}?",
                'a' => 'Yes, free parking is listed. If you are coming with several cars or a large vehicle, check with them first.',
            ];
        }

        return $out;
    }

    private function locationFaqs(Listing $listing): array
    {
        $area = $listing->area;
        if (!$area) {
            return [];
        }

        $title = $this->shortName($listing);
        $distance = self::DISTANCE_FROM_MANDWA_KM[$area->slug] ?? null;

        $out = [];

        if ($distance !== null) {
            $time = $distance <= 5 ? '10–15 minutes' : ($distance <= 15 ? '20–30 minutes' : ($distance <= 25 ? '40–55 minutes' : 'roughly 1 hour'));
            $out[] = [
                'q' => "How far is {$title} from the Mandwa ferry jetty?",
                'a' => "It is in {$area->name}, about {$distance} km from Mandwa jetty — roughly {$time} by car or auto, depending on traffic.",
            ];
        }

        $out[] = [
            'q' => "Where exactly is {$title} located?",
            'a' => filled($listing->address)
                ? "It is in {$area->name}, Alibaug, Maharashtra. The full address and a map are on this page; open the map for directions."
                : "It is in {$area->name}, Alibaug, Maharashtra. Ask the business for the exact address or a pin.",
        ];

        return $out;
    }

    private function bookingFaqs(Listing $listing): array
    {
        $title = $this->shortName($listing);
        $cat = $listing->category?->slug;
        $isBusiness = $listing->listingAttributes?->firstWhere('attribute_key', 'listing_type')?->attribute_value === 'business';

        $how = match (true) {
            $cat === 'eat' => ["How do I reserve a table at {$title}?", 'Call or WhatsApp the restaurant using the buttons on this page. Hello Alibaug does not take bookings or payments.'],
            $cat === 'services' || $isBusiness => ["How do I get in touch with {$title}?", 'Use the form on this page, or call or WhatsApp them. Your request goes straight to the business, and they reply to you directly.'],
            default => ["How do I book {$title}?", 'Send your dates and details with the form on this page, or call or WhatsApp them. Your request goes straight to the business, and they reply to you directly. Hello Alibaug does not take payments.'],
        };

        return [
            ['q' => $how[0], 'a' => $how[1]],
            [
                'q' => "Is {$title} a verified listing?",
                'a' => $listing->is_verified
                    ? 'Yes. The business has claimed this page and manages its details.'
                    : 'Not yet. Hello Alibaug added this page from public information and the business has not claimed it yet, so confirm prices and timings with them directly.',
            ],
        ];
    }

    /**
     * Listing titles are often long SEO strings ("Casa X | 6BHK Villa with Pool");
     * FAQs use only the name (see ListingName::short).
     */
    private function shortName(Listing $listing): string
    {
        return \App\Support\ListingName::short(trim((string) $listing->title));
    }

}
