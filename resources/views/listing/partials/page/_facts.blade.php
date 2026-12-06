{{-- Fact cards. Params: $facts [['icon','label','value']], $factsId, $factsHeading. --}}
@if(! empty($facts))
    <section id="{{ $factsId ?? 'at-a-glance' }}" class="border-t border-slate-200 pt-8">
        <h2 class="font-serif text-2xl font-bold text-slate-900 mb-5">{{ $factsHeading ?? 'At a glance' }}</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            @foreach($facts as $fact)
                <div class="border border-slate-200 rounded-xl p-4">
                    <span class="material-symbols-outlined text-slate-700 text-[22px]" aria-hidden="true">{{ $fact['icon'] }}</span>
                    <p class="text-sm font-semibold text-slate-900 mt-2 break-words">{{ $fact['value'] }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $fact['label'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endif
