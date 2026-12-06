{{-- resources/views/partials/schema/restaurant.blade.php --}}
@php
    $jsonLdFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $cuisine = $listing->listingAttributes->where('attribute_key', 'cuisine')->first()?->attribute_value;
    $cuisines = $cuisine ? array_map('trim', explode(',', $cuisine)) : ['Konkani', 'Seafood'];
    $primaryImage = $listing->getPrimaryImageUrl();
@endphp
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "Restaurant",
  "name": {!! json_encode($listing->title, $jsonLdFlags) !!},
  "url": "{{ route('listing.show', [$listing->category->slug, $listing->slug]) }}",
  "image": "{{ $primaryImage ?: asset('images/og-default.jpg') }}",
  "servesCuisine": {!! json_encode($cuisines, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
  "priceRange": "₹{{ number_format($listing->price) }} for two",
  "address": {
    "@type": "PostalAddress",
    "streetAddress": {!! json_encode($listing->address ?? '', $jsonLdFlags) !!},
    "addressLocality": {!! json_encode($listing->area->name ?? 'Alibaug', $jsonLdFlags) !!},
    "addressRegion": "Maharashtra",
    "addressCountry": "IN"
  },
  @if($listing->latitude && $listing->longitude)
  "geo": {
    "@type": "GeoCoordinates",
    "latitude": {{ $listing->latitude }},
    "longitude": {{ $listing->longitude }}
  },
  @endif
  "acceptsReservations": "True"
}
</script>
