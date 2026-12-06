{{-- "Things to know" list. Param: $tips (strings), $tipsHeading. --}}
@if(! empty($tips))
    <section id="things-to-know" class="border-t border-slate-200 pt-8">
        <h2 class="font-serif text-2xl font-bold text-slate-900 mb-4">{{ $tipsHeading ?? 'Things to know' }}</h2>
        <ul class="space-y-3">
            @foreach($tips as $tip)
                <li class="flex gap-3 text-[15px] text-slate-600 leading-relaxed">
                    <span class="material-symbols-outlined text-[20px] text-amber-600 flex-shrink-0 mt-0.5" aria-hidden="true">info</span>
                    {{ $tip }}
                </li>
            @endforeach
        </ul>
    </section>
@endif
