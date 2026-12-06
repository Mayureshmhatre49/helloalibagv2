{{-- The restaurant's own Instagram posts (official embeds), used as its photos. --}}
<section id="photos" class="border-t border-slate-200 pt-8">
    <h2 class="font-serif text-2xl font-bold text-slate-900 mb-4">Photos from {{ '@' . ltrim($instaHandle ?: 'instagram', '@') }}</h2>
    @include('listing.partials._instagram-embeds', ['embeds' => $listing->instagramEmbeds(), 'wrapperClass' => ''])
</section>
