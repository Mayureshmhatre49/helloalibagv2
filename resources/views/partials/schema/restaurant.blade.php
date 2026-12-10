{{-- resources/views/partials/schema/restaurant.blade.php --}}
@php
    $jsonLdFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $cuisine = $listing->listingAttributes->where('attribute_key', 'cuisine')->first()?->attribute_value;
    // Stored as codes ("farm_to_table"); left out entirely when the owner set none.
    $cuisines = collect(explode(',', (string) $cuisine))->map(fn ($c) => ucwords(str_replace('_', ' ', trim($c))))->filter()->values()->all();
    $primaryImage = $listing->getPrimaryImageUrl();
@endphp
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "Restaurant",
  "@id": "{{ route('listing.show', [$listing->category->slug, $listing->slug]) }}#restaurant",
  "name": {!! json_encode($listing->title, $jsonLdFlags) !!},
  @if(trim(strip_tags((string) $listing->description)) !== '')
  "description": {!! json_encode(\Illuminate\Support\Str::limit(trim(strip_tags($listing->description)), 200), $jsonLdFlags) !!},
  @endif
  "url": "{{ route('listing.show', [$listing->category->slug, $listing->slug]) }}",
  "image": "{{ $primaryImage ?: asset('images/og-default.jpg') }}",
  @if($cuisines)
  "servesCuisine": {!! json_encode($cuisines, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
  @endif
  @if($listing->price > 0)
  "priceRange": "₹{{ number_format($listing->price) }} for two",
  @endif
  @if($listing->phone)
  "telephone": {!! json_encode($listing->phone, $jsonLdFlags) !!},
  @endif
  @if($listing->latitude && $listing->longitude)
  "geo": {
    "@type": "GeoCoordinates",
    "latitude": {{ $listing->latitude }},
    "longitude": {{ $listing->longitude }}
  },
  @endif
  "address": {
    "@type": "PostalAddress",
    "streetAddress": {!! json_encode($listing->address ?? '', $jsonLdFlags) !!},
    "addressLocality": {!! json_encode($listing->area->name ?? 'Alibaug', $jsonLdFlags) !!},
    "addressRegion": "Maharashtra",
    "addressCountry": "IN"
  }
}
</script>
