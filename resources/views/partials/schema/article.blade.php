{{-- resources/views/partials/schema/article.blade.php --}}
@php
    $jsonLdFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $words = str_word_count(strip_tags($post->content ?? ''));
@endphp
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "Article",
  "headline": {!! json_encode($post->title, $jsonLdFlags) !!},
  "description": {!! json_encode(\Illuminate\Support\Str::limit(strip_tags($post->meta_description ?: ($post->excerpt ?: $post->content)), 200), $jsonLdFlags) !!},
  "image": {!! json_encode($ogImageUrl ?? $post->getFeaturedImageUrl(), $jsonLdFlags) !!},
  "datePublished": "{{ $post->published_at ? $post->published_at->toIso8601String() : $post->created_at->toIso8601String() }}",
  "dateModified": "{{ $post->updated_at ? $post->updated_at->toIso8601String() : $post->created_at->toIso8601String() }}",
  "author": {
    "@type": "Person",
    "name": {!! json_encode($post->author->name ?? 'Ankit Deshmukh', $jsonLdFlags) !!}
  },
  "publisher": { "@id": "https://helloalibaug.com/#organization" },
  "mainEntityOfPage": {
    "@type": "WebPage",
    "@id": "{{ route('blog.show', $post->slug) }}"
  },
  @if($post->category)
  "articleSection": {!! json_encode($post->category->name, $jsonLdFlags) !!},
  @endif
  "wordCount": {{ $words }},
  "inLanguage": "en-IN"
}
</script>
