{{-- Description, collapsed after a few lines. Param: $aboutHeading. --}}
@if($listing->description)
    <section id="about" class="border-t border-slate-200 pt-8"
             x-data="{ expanded: false, hasOverflow: false }"
             x-init="$nextTick(() => { hasOverflow = $refs.desc.scrollHeight > $refs.desc.clientHeight })">
        <h2 class="font-serif text-2xl font-bold text-slate-900 mb-4">{{ $aboutHeading ?? 'About' }}</h2>
        <div x-ref="desc" :class="expanded ? '' : 'max-h-40 overflow-hidden'"
             class="text-slate-600 text-[15px] leading-relaxed whitespace-pre-line">{{ $listing->description }}</div>
        <button type="button" x-show="hasOverflow || expanded" x-cloak @click="expanded = !expanded"
                class="mt-2 text-sm font-semibold text-primary hover:underline" x-text="expanded ? 'Read less' : 'Read more'">Read more</button>
    </section>
@endif
