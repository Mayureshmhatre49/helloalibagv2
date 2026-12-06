            @if($menuPhotos->count() > 0)
                <section id="menu" class="border-t border-slate-200 pt-8">
                    <h2 class="font-serif text-2xl font-bold text-slate-900 flex items-center gap-2 mb-4">
                        <span class="material-symbols-outlined text-amber-500" aria-hidden="true">menu_book</span>
                        Menu &amp; Food
                    </h2>
                    <div class="flex gap-3 overflow-x-auto pb-2 scrollbar-none snap-x snap-mandatory">
                        @foreach($menuPhotos as $photo)
                            <div class="flex-shrink-0 w-48 snap-start rounded-xl overflow-hidden border border-slate-100 aspect-[3/4] bg-slate-100 cursor-zoom-in"
                                 x-data="{ open: false }" @click="open = true">
                                <img src="{{ $photo->url }}" alt="{{ $listing->title }} menu"
                                     loading="lazy" decoding="async"
                                     class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                                {{-- Fullscreen lightbox --}}
                                <div x-show="open" x-cloak @click.stop="open = false"
                                     class="fixed inset-0 z-[70] bg-black/85 flex items-center justify-center p-4"
                                     x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                                    <img src="{{ $photo->url }}" alt="{{ $listing->title }} menu"
                                         loading="lazy" decoding="async"
                                         class="max-w-full max-h-full object-contain rounded-2xl shadow-2xl">
                                    <button type="button" aria-label="Close" @click.stop="open = false" class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/20 text-white flex items-center justify-center hover:bg-white/30 transition-colors">
                                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-slate-500 mt-2">Scroll to see all · tap to zoom</p>
                </section>
            @endif

