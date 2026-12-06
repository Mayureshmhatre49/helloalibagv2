            @if($hasPlatformSection || $instaHandle)
                <section id="order-book" class="border-t border-slate-200 pt-8">
                    <h2 class="font-serif text-2xl font-bold text-slate-900 mb-4">Order, book and follow</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        @foreach($activePlatforms as $platformKey)
                            @php
                                $pd  = $platformDefs[$platformKey];
                                $url = $urlMap[$pd['url_key']] ?? '';
                            @endphp
                            @if($url)
                                <a href="{{ $url }}" target="_blank" rel="noopener"
                                   class="group flex items-center gap-3 p-3 rounded-xl border-2 transition-all hover:shadow-md"
                                   style="border-color: {{ $pd['color'] }}30; background-color: {{ $pd['bg'] }};">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white font-black text-sm flex-shrink-0 shadow-sm"
                                         style="background-color: {{ $pd['color'] }};">
                                        {{ strtoupper(substr($pd['label'], 0, 1)) }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-bold text-sm leading-none mb-0.5" style="color: {{ $pd['text'] }}">{{ $pd['label'] }}</p>
                                        <p class="text-xs text-slate-500">{{ $pd['desc'] }}</p>
                                    </div>
                                    <span class="material-symbols-outlined text-[16px] text-slate-300 group-hover:text-slate-500 transition-colors flex-shrink-0" aria-hidden="true">open_in_new</span>
                                </a>
                            @else
                                <div class="flex items-center gap-3 p-3 rounded-xl border-2"
                                     style="border-color: {{ $pd['color'] }}30; background-color: {{ $pd['bg'] }};">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white font-black text-sm flex-shrink-0"
                                         style="background-color: {{ $pd['color'] }};">
                                        {{ strtoupper(substr($pd['label'], 0, 1)) }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-bold text-sm leading-none mb-0.5" style="color: {{ $pd['text'] }}">{{ $pd['label'] }}</p>
                                        <p class="text-xs text-slate-500">{{ $pd['desc'] }}</p>
                                    </div>
                                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full" style="background-color: {{ $pd['color'] }}20; color: {{ $pd['text'] }}">Listed</span>
                                </div>
                            @endif
                        @endforeach

                        @if($instaHandle)
                            <a href="https://instagram.com/{{ ltrim($instaHandle, '@') }}" target="_blank" rel="noopener"
                               class="group flex items-center gap-3 p-3 rounded-xl border-2 transition-all hover:shadow-md"
                               style="border-color: #E1306C30; background-color: #FFF0F5;">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 shadow-sm"
                                     style="background: linear-gradient(135deg, #F58529 0%, #DD2A7B 50%, #8134AF 100%);">
                                    <svg class="w-4 h-4 text-white fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-bold text-sm leading-none mb-0.5 text-pink-700">Instagram</p>
                                    <p class="text-xs text-slate-500 truncate">{{ $instaHandle }}</p>
                                </div>
                                <span class="material-symbols-outlined text-[16px] text-slate-300 group-hover:text-pink-400 transition-colors flex-shrink-0" aria-hidden="true">open_in_new</span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif
