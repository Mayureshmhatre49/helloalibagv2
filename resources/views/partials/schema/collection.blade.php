{{-- CollectionPage with an ItemList of what the page lists (categories, areas,
     blog archives). Needs $name, $description, $url and $items: a list of
     ['name' => ..., 'url' => ...] for the items on this page. --}}
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $name,
    'description' => $description,
    'url' => $url,
    'isPartOf' => ['@id' => 'https://helloalibaug.com/#website'],
    'inLanguage' => 'en-IN',
    'mainEntity' => count($items) ? [
        '@type' => 'ItemList',
        'numberOfItems' => count($items),
        'itemListElement' => collect($items)->values()->map(fn ($item, $i) => [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $item['name'],
            'url' => $item['url'],
        ])->all(),
    ] : null,
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
