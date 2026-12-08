{{-- Article data for the hand-written guide pages (how to reach, beaches).
     Needs $headline, $description, $url, $published, $modified (Y-m-d). Change
     $modified only when the guide's content is actually revised. --}}
<script type="application/ld+json">
{!! json_encode([
    '@@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $headline,
    'description' => $description,
    'image' => asset('images/og-default.jpg'),
    'datePublished' => $published . 'T00:00:00+05:30',
    'dateModified' => $modified . 'T00:00:00+05:30',
    'author' => ['@type' => 'Organization', 'name' => 'Hello Alibaug', 'url' => route('home')],
    'publisher' => ['@id' => 'https://helloalibaug.com/#organization'],
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
    'inLanguage' => 'en-IN',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
