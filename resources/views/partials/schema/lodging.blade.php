{{-- resources/views/partials/schema/lodging.blade.php --}}
@php
    $jsonLdFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $bedrooms = $listing->listingAttributes->where('attribute_key', 'bedrooms')->first()?->attribute_value;
    $images = $listing->images->pluck('url')->toArray();
    $primaryImage = $listing->getPrimaryImageUrl();
    if ($primaryImage && !in_array($primaryImage, $images)) {
        array_unshift($images, $primaryImage);
    }
@endphp
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "LodgingBusiness",
  "@id": "{{ route('listing.show', [$listing->category->slug, $listing->slug]) }}#lodging",
  "name": {!! json_encode($listing->title, $jsonLdFlags) !!},
  "description": {!! json_encode(\Illuminate\Support\Str::limit(strip_tags($listing->description), 200), $jsonLdFlags) !!},
  "url": "{{ route('listing.show', [$listing->category->slug, $listing->slug]) }}",
  "image": {!! json_encode($images, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
  @if($listing->phone)
  "telephone": {!! json_encode($listing->phone, $jsonLdFlags) !!},
  @endif
  @if($listing->price > 0)
  "priceRange": "From ₹{{ number_format($listing->price) }} per night",
  "makesOffer": {
    "@type": "Offer",
    "priceSpecification": {
      "@type": "UnitPriceSpecification",
      "price": {{ (int) $listing->price }},
      "priceCurrency": "INR",
      "unitCode": "DAY",
      "referenceQuantity": { "@type": "QuantitativeValue", "value": 1, "unitCode": "DAY" }
    },
    "availability": "https://schema.org/InStock"
  },
  @endif
  "address": {
    "@type": "PostalAddress",
    "streetAddress": {!! json_encode($listing->address ?? '', $jsonLdFlags) !!},
    "addressLocality": {!! json_encode($listing->area->name ?? 'Alibaug', $jsonLdFlags) !!},
    "addressRegion": "Maharashtra",
    "postalCode": "402201",
    "addressCountry": "IN"
  },
  @if($listing->latitude && $listing->longitude)
  "geo": {
    "@type": "GeoCoordinates",
    "latitude": {{ $listing->latitude }},
    "longitude": {{ $listing->longitude }}
  },
  @endif
  @if($bedrooms)
  "numberOfRooms": {{ (int) $bedrooms }},
  @endif
  "currenciesAccepted": "INR"
}
</script>
