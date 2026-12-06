{{-- Sticky section menu. $sections: [['id' => ..., 'label' => ...], ...].
     Its offset follows the site header's real height, which changes with width. --}}
<nav aria-label="Page sections"
     class="sticky top-16 z-30 bg-white border-b border-slate-200 -mx-4 px-4 sm:mx-0 sm:px-0 mb-6"
     x-data="{ active: @js($sections[0]['id'] ?? ''), top: 64 }"
     :style="'top:' + top + 'px'"
     @resize.window.debounce.150ms="top = document.querySelector('header')?.offsetHeight ?? 64; document.documentElement.style.scrollPaddingTop = (top + 60) + 'px'"
     x-init="
        top = document.querySelector('header')?.offsetHeight ?? 64;
        document.documentElement.style.scrollPaddingTop = (top + 60) + 'px';
        const obs = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) active = e.target.id }), { rootMargin: '-140px 0px -60% 0px' });
        @js(array_column($sections, 'id')).forEach(id => { const el = document.getElementById(id); el && obs.observe(el) });
     ">
    <div class="flex gap-6 overflow-x-auto overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden text-sm">
        @foreach($sections as $s)
            <a href="#{{ $s['id'] }}"
               class="whitespace-nowrap py-3.5 border-b-2 -mb-px transition-colors"
               :class="active === '{{ $s['id'] }}' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800'">
                {{ $s['label'] }}
            </a>
        @endforeach
    </div>
</nav>
