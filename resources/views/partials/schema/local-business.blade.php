{{-- resources/views/partials/schema/local-business.blade.php
     Business data for listings that are neither stays nor restaurants:
     services, experiences, event venues and real estate businesses.
     Needs $listing and $type (a schema.org type such as LocalBusiness or
     EventVenue). States only what the listing itself says. --}}
@php
    $listingUrl = route('listing.show', [$listing->category->slug, $listing->slug]);
    $description = trim(strip_tags((string) $listing->description));
    $images = $listing->images->pluck('url')->filter()->values()->all();
    $primaryImage = $listing->getPrimaryImageUrl();
    if ($primaryImage && ! in_array($primaryImage, $images, true)) {
        array_unshift($images, $primaryImage);
    }
    $data = array_filter([
        '@context' => 'https://schema.org',
        '@type' => $type,
        '@id' => $listingUrl . '#business',
        'name' => $listing->title,
        'description' => $description !== '' ? \Illuminate\Support\Str::limit($description, 200) : null,
        'url' => $listingUrl,
        'image' => $images ?: null,
        'telephone' => $listing->phone ?: null,
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $listing->address ?: null,
            'addressLocality' => $listing->area->name ?? 'Alibaug',
            'addressRegion' => 'Maharashtra',
            'addressCountry' => 'IN',
        ]),
        'geo' => $listing->latitude && $listing->longitude ? [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $listing->latitude,
            'longitude' => (float) $listing->longitude,
        ] : null,
    ]);
@endphp
<script type="application/ld+json">
{!! json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
