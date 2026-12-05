{{--
    Instagram posts shown through Instagram's official embed. The photos stay
    hosted by Instagram (and vanish here if the owner deletes them); every
    embed credits and links back to the account that posted it.
    Expects: $embeds (from Listing::instagramEmbeds()), $listing, optional $heading.
--}}
@if(! empty($embeds))
    <section class="{{ $wrapperClass ?? 'mb-6' }} min-w-0 max-w-full" aria-label="Photos from Instagram">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-bold text-slate-700 flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px] text-pink-600" aria-hidden="true">photo_camera</span>
                {{ $heading ?? 'Photos from Instagram' }}
            </h2>
            <a href="{{ $embeds[0]['url'] }}" target="_blank" rel="noopener nofollow" class="text-xs font-semibold text-primary hover:underline">View on Instagram</a>
        </div>
        <div class="flex gap-4 overflow-x-auto snap-x snap-mandatory pb-2 -mx-1 px-1">
            @foreach($embeds as $i => $post)
                <div class="snap-start shrink-0 w-[85%] max-w-[328px] sm:w-[328px] rounded-2xl overflow-hidden border border-slate-200 bg-white">
                    <iframe src="{{ $post['embed'] }}"
                            title="Instagram post {{ $i + 1 }} about {{ $listing->title }}"
                            loading="{{ $i < 2 ? 'eager' : 'lazy' }}"
                            class="w-full block" style="height: 560px; border: 0;"
                            scrolling="no" allowtransparency="true"
                            referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
            @endforeach
        </div>
        <p class="text-[11px] text-slate-400 mt-2">Posts are shown from the business's public Instagram via Instagram's embed and remain the property of their owners.</p>
    </section>
@endif
