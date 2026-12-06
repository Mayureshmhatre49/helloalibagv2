{{--
  Shared listing page (see docs/listing-layouts.md). A category template sets:
    $badges     photo badges [['icon','label']]
    $chips      key facts under the title [['icon','label']]
    $statusLine optional ['open' => bool|null, 'text' => string]
    $talkLabel  heading of the Call / WhatsApp strip
    $overviewExtra  optional view included at the end of the overview
    $blocks     ordered sections after the overview:
                [['id','label','view','show' => bool, 'with' => [params]], ...]
    card params (see page/_card) and bar params (see page/_bottom-bar)
--}}
@php
    // Contact links for the overview strip, side card and phone bar.
    $telHref  = $listing->phone ? 'tel:' . preg_replace('/[^0-9+]/', '', $listing->phone) : null;
    $waNumber = $listing->whatsapp ? substr(preg_replace('/\D/', '', $listing->whatsapp), -10) : null;
    $waHref   = $waNumber
        ? 'https://wa.me/91' . $waNumber . '?text=' . urlencode(trim("Hi, I found {$listing->title} on Hello Alibaug. " . ($waIntent ?? 'I would like to know more.')))
        : null;

    $shownBlocks = array_values(array_filter($blocks, fn ($b) => $b['show'] ?? true));
    $sections = array_merge(
        [['id' => 'overview', 'label' => 'Overview']],
        array_map(fn ($b) => ['id' => $b['id'], 'label' => $b['label']], $shownBlocks)
    );
@endphp

<div class="bg-white pb-24 lg:pb-12">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

    @include('listing.partials._breadcrumb')
    @include('listing.partials._gallery', ['galleryLayout' => 'mosaic', 'galleryBadges' => $badges ?? [], 'instagramInGallery' => $instagramInGallery ?? true])

    <div class="flex flex-col lg:flex-row gap-10 lg:items-start">
        <div class="flex-1 min-w-0 w-full">
            @include('listing.partials.page._nav', ['sections' => $sections])

            <div class="space-y-10">
                <section id="overview">
                    @include('listing.partials.page._overview')
                    @if(! empty($overviewExtra))
                        @include($overviewExtra)
                    @endif
                </section>

                @foreach($shownBlocks as $block)
                    @include($block['view'], $block['with'] ?? [])
                @endforeach
            </div>
        </div>

        @include($cardView ?? 'listing.partials.page._card')
    </div>

    @include('listing.partials._related')
</div>
</div>

@include('listing.partials.page._bottom-bar')
