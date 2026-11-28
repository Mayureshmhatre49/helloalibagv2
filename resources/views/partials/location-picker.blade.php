{{--
    Reusable location picker.
    Params (via @include):
      $latitude, $longitude  — current values (nullable)
      $areas                 — collection of areas with id/latitude/longitude (for recentre-on-area-change)
      $googleBusinessUrl     — current Google Business Profile link (nullable)
    Emits inputs named `latitude`, `longitude` and `google_business_url`.
    Reads the sibling <select name="area_id"> to recentre when the area changes.
--}}
@php
    $pickerId = 'locpick_' . uniqid();
    $curLat = old('latitude', $latitude ?? null);
    $curLng = old('longitude', $longitude ?? null);
    $curGmb = old('google_business_url', $googleBusinessUrl ?? null);
    $areaCentroids = collect($areas ?? [])
        ->filter(fn ($a) => $a->latitude !== null && $a->longitude !== null)
        ->mapWithKeys(fn ($a) => [$a->id => [(float) $a->latitude, (float) $a->longitude]]);

    // When the admin has enabled the Google Maps integration, the picker shows a
    // Google map — Google's terms don't allow Places search results (which the
    // search box returns in that mode) to be shown on a non-Google map. Leaflet
    // + OpenStreetMap stays as the default and as the fallback if Google fails.
    $mapApi = app(\App\Services\MapApiService::class);
    $useGoogleMap = $mapApi->isEnabled();
    if ($useGoogleMap) {
        // One Maps JS initialization per render, same as the /map page.
        $mapApi->recordHit(\App\Models\MapApiUsageLog::TYPE_MAP_LOAD);
    }
@endphp

@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
              integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @endpush
@endonce

<div class="location-picker" data-picker="{{ $pickerId }}" data-areas="{{ json_encode($areaCentroids) }}"
     data-provider="{{ $useGoogleMap ? 'google' : 'leaflet' }}">

    {{-- Google Business Profile — sits above the map because it's the other
         half of "where is this business", and many owners already have one. --}}
    <div class="mb-5">
        <label for="google_business_url" class="block text-sm font-bold text-slate-700 mb-1">
            Google Business Profile <span class="text-slate-500 font-normal">(optional)</span>
        </label>
        <p class="text-xs text-slate-500 mb-2">Paste your Google Maps / Business Profile link. Visitors get a button to open it for reviews, photos and directions.</p>
        <div class="relative">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[20px] pointer-events-none">storefront</span>
            <input type="url" name="google_business_url" id="google_business_url"
                   value="{{ $curGmb }}" maxlength="255"
                   placeholder="https://maps.app.goo.gl/… or https://g.page/…"
                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm focus:ring-primary {{ $errors->has('google_business_url') ? 'border-red-300 focus:border-red-400' : 'border-slate-200 focus:border-primary' }}">
        </div>
        @error('google_business_url')
            <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
        @enderror
        <p class="text-[11px] text-slate-500 mt-1.5">
            On Google Maps, find your business → <strong>Share</strong> → copy the link.
        </p>
    </div>

    <div class="flex items-center justify-between mb-2">
        <label class="block text-sm font-bold text-slate-700">Pin exact location</label>
        <button type="button" data-locate class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
            <span class="material-symbols-outlined text-[16px]">my_location</span> Use my location
        </button>
    </div>
    <p class="text-xs text-slate-500 mb-2">
        @if($useGoogleMap)
            Search for your business name as it appears on Google Maps, or drag the pin to mark exactly where you are. This is what shows on the public map.
        @else
            Search for your address, or drag the pin to mark exactly where your business is. This is what shows on the public map.
        @endif
    </p>

    {{-- Address search — jumps the pin straight to a matched address. --}}
    <div class="relative mb-2" data-search-wrap>
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[20px] pointer-events-none">search</span>
        <input type="text" data-search autocomplete="off"
               placeholder="{{ $useGoogleMap ? 'Search your business or address — e.g. Kihim Beach Cafe' : 'Search address or landmark — e.g. Nagaon Beach Road' }}"
               class="w-full pl-10 pr-9 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-primary focus:ring-primary">
        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 hidden" data-search-spinner>
            <span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>
        </span>
        <div data-search-results
             class="absolute z-30 left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden max-h-60 overflow-y-auto hidden"></div>
    </div>

    <div id="{{ $pickerId }}" class="w-full h-64 rounded-xl overflow-hidden border border-slate-200 bg-slate-100" style="z-index:0;"></div>

    <div class="flex items-center gap-2 mt-2">
        <p class="text-xs text-slate-500" data-coords>
            @if($curLat && $curLng)
                Pinned at {{ number_format((float) $curLat, 5) }}, {{ number_format((float) $curLng, 5) }}
            @else
                No exact pin set — the area centre will be used until you drop one.
            @endif
        </p>
        <button type="button" data-clear class="text-xs text-slate-500 hover:text-red-500 underline ml-auto {{ ($curLat && $curLng) ? '' : 'hidden' }}">Clear pin</button>
    </div>

    {{-- Exact coordinates, editable. These are the real submitted fields, so the
         map and the boxes can never disagree about what gets saved. --}}
    <div class="grid grid-cols-2 gap-2 mt-2">
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Latitude</label>
            <input type="text" name="latitude" value="{{ $curLat }}" data-lat inputmode="decimal"
                   placeholder="18.64140"
                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm font-mono focus:border-primary focus:ring-primary">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Longitude</label>
            <input type="text" name="longitude" value="{{ $curLng }}" data-lng inputmode="decimal"
                   placeholder="72.87220"
                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm font-mono focus:border-primary focus:ring-primary">
        </div>
    </div>
    <p class="text-[11px] text-slate-500 mt-1">Have exact coordinates? Paste them here and the pin will move.</p>
</div>

@once
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
        // ── Map adapters ──────────────────────────────────────────────────
        // The picker logic below only talks to this small interface, so the
        // same code drives either a Leaflet/OpenStreetMap map or a Google map.
        //   setView(lat, lng, zoom) · setMarker(lat, lng) · setMarkerOpacity(o)
        //   getMarker() → {lat, lng} · onClick(cb) · onDragEnd(cb) · refresh()
        function leafletAdapter(container, start, zoom, hasPin) {
            var map = L.map(container, { scrollWheelZoom: false }).setView(start, zoom);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap', maxZoom: 19
            }).addTo(map);
            var marker = L.marker(start, { draggable: true, opacity: hasPin ? 1 : 0.35 }).addTo(map);
            return {
                setView: function (lat, lng, z) { map.setView([lat, lng], z); },
                setMarker: function (lat, lng) { marker.setLatLng([lat, lng]); },
                setMarkerOpacity: function (o) { marker.setOpacity(o); },
                getMarker: function () { var ll = marker.getLatLng(); return { lat: ll.lat, lng: ll.lng }; },
                onClick: function (cb) { map.on('click', function (e) { cb(e.latlng.lat, e.latlng.lng); }); },
                onDragEnd: function (cb) { marker.on('dragend', function () { var ll = marker.getLatLng(); cb(ll.lat, ll.lng); }); },
                // Leaflet renders grey tiles if built inside a hidden container
                // (wizard steps / tabs), so it needs a size recalculation on reveal.
                refresh: function () { map.invalidateSize(); },
                raw: map,
            };
        }

        function googleAdapter(container, start, zoom, hasPin) {
            var center = { lat: start[0], lng: start[1] };
            var map = new google.maps.Map(container, {
                center: center, zoom: zoom,
                gestureHandling: 'cooperative',
                mapTypeControl: false, streetViewControl: false, fullscreenControl: false,
                clickableIcons: false,
            });
            var marker = new google.maps.Marker({ position: center, map: map, draggable: true, opacity: hasPin ? 1 : 0.35 });
            return {
                setView: function (lat, lng, z) { map.setCenter({ lat: lat, lng: lng }); if (z) map.setZoom(z); },
                setMarker: function (lat, lng) { marker.setPosition({ lat: lat, lng: lng }); },
                setMarkerOpacity: function (o) { marker.setOpacity(o); },
                getMarker: function () { var p = marker.getPosition(); return { lat: p.lat(), lng: p.lng() }; },
                onClick: function (cb) { map.addListener('click', function (e) { cb(e.latLng.lat(), e.latLng.lng()); }); },
                onDragEnd: function (cb) { marker.addListener('dragend', function () { var p = marker.getPosition(); cb(p.lat(), p.lng()); }); },
                refresh: function () {}, // Google maps resize themselves
                raw: map,
            };
        }

        // Loads the Maps JS API once; resolves false if it can't (bad key,
        // network, blocked script), so the picker can fall back to Leaflet.
        var googleMapsReady = null;
        function loadGoogleMaps() {
            if (googleMapsReady) return googleMapsReady;
            var key = @json($useGoogleMap ? $mapApi->apiKey() : null);
            if (!key) return (googleMapsReady = Promise.resolve(false));
            googleMapsReady = new Promise(function (resolve) {
                var settled = false;
                function done(ok) { if (!settled) { settled = true; resolve(ok); } }
                // Google calls this global when the key is rejected.
                window.gm_authFailure = function () {
                    document.querySelectorAll('.location-picker[data-provider="google"]').forEach(function (el) {
                        if (el._fallbackToLeaflet) el._fallbackToLeaflet();
                    });
                    done(false);
                };
                window.__locpickGoogleReady = function () { done(!!(window.google && google.maps && google.maps.Map)); };
                var s = document.createElement('script');
                s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key)
                      + '&v=weekly&loading=async&callback=__locpickGoogleReady';
                s.async = true;
                s.onerror = function () { done(false); };
                document.head.appendChild(s);
                setTimeout(function () { done(false); }, 10000);
            });
            return googleMapsReady;
        }

        window.initLocationPicker = function (rootEl) {
            if (rootEl.dataset.inited) return;
            rootEl.dataset.inited = '1';
            var container = rootEl.querySelector('div[id^="locpick_"]');

            function startLeaflet() {
                if (!window.L) return;
                if (rootEl._picker) return;
                rootEl.dataset.provider = 'leaflet';
                setupPicker(rootEl, function (start, zoom, hasPin) { return leafletAdapter(container, start, zoom, hasPin); });
            }

            if (rootEl.dataset.provider !== 'google') { startLeaflet(); return; }

            // If Google rejects the key after the map was drawn, swap in Leaflet
            // so the owner is never left with an unusable "can't load" map.
            rootEl._fallbackToLeaflet = function () {
                if (rootEl.dataset.provider === 'leaflet') return;
                container.innerHTML = '';
                container.removeAttribute('style');
                rootEl._picker = null;
                startLeaflet();
            };

            loadGoogleMaps().then(function (ok) {
                if (!ok || rootEl.dataset.provider !== 'google') { startLeaflet(); return; }
                setupPicker(rootEl, function (start, zoom, hasPin) { return googleAdapter(container, start, zoom, hasPin); });
            });
        };

        function setupPicker(rootEl, makeMap) {
            var ALIBAUG   = [18.6414, 72.8722];
            var container = rootEl.querySelector('div[id^="locpick_"]');
            var latInput  = rootEl.querySelector('[data-lat]');
            var lngInput  = rootEl.querySelector('[data-lng]');
            var coordsEl  = rootEl.querySelector('[data-coords]');
            var clearBtn  = rootEl.querySelector('[data-clear]');
            var locateBtn = rootEl.querySelector('[data-locate]');
            var areaCentroids = JSON.parse(rootEl.getAttribute('data-areas') || '{}');

            var hasPin = !!(latInput.value && lngInput.value);
            var start  = hasPin ? [parseFloat(latInput.value), parseFloat(lngInput.value)] : ALIBAUG;

            var map = makeMap(start, hasPin ? 15 : 12, hasPin);
            rootEl._picker = map;

            function setPin(lat, lng, zoom) {
                map.setMarker(lat, lng);
                map.setMarkerOpacity(1);
                latInput.value = lat.toFixed(7);
                lngInput.value = lng.toFixed(7);
                coordsEl.textContent = 'Pinned at ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
                clearBtn.classList.remove('hidden');
                if (zoom) map.setView(lat, lng, zoom);
            }

            rootEl._setPin = setPin;
            map.onDragEnd(function (lat, lng) { setPin(lat, lng); });
            map.onClick(function (lat, lng) { setPin(lat, lng); });

            // Guarded: the picker may be rebuilt (Google → Leaflet fallback), and
            // the DOM controls must only be wired up once.
            var wireControls = !rootEl._controlsWired;
            rootEl._controlsWired = true;
            if (wireControls) clearBtn.addEventListener('click', function () {
                latInput.value = ''; lngInput.value = '';
                rootEl._picker.setMarkerOpacity(0.35);
                coordsEl.textContent = 'No exact pin set — the area centre will be used until you drop one.';
                clearBtn.classList.add('hidden');
            });

            // ── Typing coordinates directly moves the pin ──────────────────
            function applyTypedCoords() {
                var lat = parseFloat(latInput.value);
                var lng = parseFloat(lngInput.value);
                if (isNaN(lat) || isNaN(lng)) return;
                if (lat < -90 || lat > 90 || lng < -180 || lng > 180) {
                    coordsEl.textContent = 'Those coordinates aren’t valid — latitude is -90 to 90, longitude -180 to 180.';
                    return;
                }
                rootEl._picker.setMarker(lat, lng);
                rootEl._picker.setMarkerOpacity(1);
                coordsEl.textContent = 'Pinned at ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
                clearBtn.classList.remove('hidden');
                rootEl._picker.setView(lat, lng, 16);
            }
            if (wireControls) [latInput, lngInput].forEach(function (input) {
                input.addEventListener('change', applyTypedCoords);
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') { e.preventDefault(); applyTypedCoords(); }
                });
            });

            // ── Address autocomplete ───────────────────────────────────────
            var searchInput = rootEl.querySelector('[data-search]');
            var resultsEl   = rootEl.querySelector('[data-search-results]');
            var spinnerEl   = rootEl.querySelector('[data-search-spinner]');
            var searchWrap  = rootEl.querySelector('[data-search-wrap]');

            if (wireControls && searchInput && resultsEl) {
                var searchTimer = null;
                var lastQuery = '';
                var activeController = null;

                function hideResults() { resultsEl.classList.add('hidden'); resultsEl.innerHTML = ''; }

                function renderResults(items) {
                    if (!items.length) {
                        resultsEl.innerHTML = '<div class="px-4 py-3 text-sm text-slate-500">No matches in the Alibaug area — try a nearby landmark, or drag the pin.</div>';
                        resultsEl.classList.remove('hidden');
                        return;
                    }
                    resultsEl.innerHTML = '';
                    items.forEach(function (item) {
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'w-full text-left px-4 py-2.5 hover:bg-primary/5 border-b border-slate-50 last:border-0 transition-colors';
                        var main = document.createElement('p');
                        main.className = 'text-sm font-semibold text-slate-800';
                        main.textContent = item.label;
                        btn.appendChild(main);
                        if (item.detail) {
                            var sub = document.createElement('p');
                            sub.className = 'text-xs text-slate-500';
                            sub.textContent = item.detail;
                            btn.appendChild(sub);
                        }
                        btn.addEventListener('click', function () {
                            rootEl._setPin(item.lat, item.lon, 17);
                            searchInput.value = item.label;
                            hideResults();
                        });
                        resultsEl.appendChild(btn);
                    });
                    resultsEl.classList.remove('hidden');
                }

                searchInput.addEventListener('input', function () {
                    var q = searchInput.value.trim();
                    clearTimeout(searchTimer);

                    if (q.length < 3) { hideResults(); return; }
                    if (q === lastQuery) return;

                    // Debounced so a typed address is a few requests, not one per keystroke.
                    searchTimer = setTimeout(function () {
                        lastQuery = q;
                        if (activeController) activeController.abort();
                        activeController = new AbortController();
                        spinnerEl.classList.remove('hidden');

                        fetch('{{ route('places.search') }}?q=' + encodeURIComponent(q), {
                            headers: { 'Accept': 'application/json' },
                            signal: activeController.signal,
                        })
                            .then(function (r) { return r.ok ? r.json() : { results: [] }; })
                            .then(function (data) {
                                spinnerEl.classList.add('hidden');
                                renderResults(data.results || []);
                            })
                            .catch(function (err) {
                                if (err.name === 'AbortError') return;
                                spinnerEl.classList.add('hidden');
                                hideResults();
                            });
                    }, 350);
                });

                searchInput.addEventListener('keydown', function (e) {
                    // The picker sits inside a form — Enter must search, not submit.
                    if (e.key === 'Enter') e.preventDefault();
                    if (e.key === 'Escape') hideResults();
                });

                document.addEventListener('click', function (e) {
                    if (searchWrap && !searchWrap.contains(e.target)) hideResults();
                });
            }

            if (wireControls && locateBtn) {
                // Locating on a phone is progressive, not instant: the browser
                // permission prompt (and on Android the "improve location
                // accuracy" dialog) can sit on screen for many seconds, and a
                // cold GPS lock takes longer still.
                //
                // getCurrentPosition with a short timeout counts that waiting
                // time against its own budget, so it would fail with TIMEOUT
                // while the user was still reading the prompt — which is why
                // this used to need two taps: the first tap only granted
                // permission, the second actually got a position.
                //
                // watchPosition instead delivers a coarse network fix almost
                // immediately, then better GPS fixes as they arrive. We move
                // the pin on the first fix, keep refining while accuracy
                // improves, and stop once it is good enough — one tap.
                var GOOD_ENOUGH_M = 25;   // stop refining at this accuracy
                var MAX_WAIT_MS   = 25000; // never keep the GPS running longer
                var originalLabel = locateBtn.innerHTML;
                var watchId = null, stopTimer = null, bestAccuracy = Infinity, done = false;

                function restoreButton() {
                    locateBtn.disabled = false;
                    locateBtn.innerHTML = originalLabel;
                }

                function stopLocating(message) {
                    if (done) return;
                    done = true;
                    if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
                    clearTimeout(stopTimer);
                    restoreButton();
                    if (message) coordsEl.textContent = message;
                }

                locateBtn.addEventListener('click', function () {
                    if (!navigator.geolocation) {
                        coordsEl.textContent = 'Location is not supported by this browser — drag the pin instead.';
                        return;
                    }

                    // Reset state so repeat taps behave predictably.
                    if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                    clearTimeout(stopTimer);
                    bestAccuracy = Infinity;
                    done = false;

                    locateBtn.disabled = true;
                    locateBtn.innerHTML = '<span class="material-symbols-outlined text-[16px]">hourglass_top</span> Locating…';
                    coordsEl.textContent = 'Waiting for your device — allow location access if your browser asks.';

                    watchId = navigator.geolocation.watchPosition(function (pos) {
                        var accuracy = Math.round(pos.coords.accuracy);

                        // Only move the pin when the fix is genuinely better,
                        // so it doesn't jitter between readings.
                        if (accuracy < bestAccuracy) {
                            bestAccuracy = accuracy;
                            rootEl._setPin(pos.coords.latitude, pos.coords.longitude, accuracy <= 50 ? 17 : 15);
                            coordsEl.textContent = 'Pinned at ' + pos.coords.latitude.toFixed(5) + ', ' + pos.coords.longitude.toFixed(5)
                                + ' (±' + accuracy + ' m)'
                                + (accuracy > GOOD_ENOUGH_M ? ' — still improving, or drag the pin yourself.' : '');
                        }

                        // A usable pin exists now, so let them carry on while
                        // accuracy quietly improves in the background.
                        restoreButton();

                        if (accuracy <= GOOD_ENOUGH_M) stopLocating(null);
                    }, function (err) {
                        if (err.code === err.PERMISSION_DENIED) {
                            stopLocating('Location access was blocked — allow it in your browser settings, or just drag the pin.');
                        } else if (bestAccuracy === Infinity) {
                            stopLocating('Couldn’t get your location — drag the pin to set it manually.');
                        } else {
                            stopLocating(null); // already have a usable fix; keep it
                        }
                    }, {
                        enableHighAccuracy: true,
                        // Generous, because this budget also covers the time the
                        // permission dialog is open.
                        timeout: 30000,
                        // Accept a fix up to a minute old so a recently-located
                        // device pins instantly instead of waiting on GPS.
                        maximumAge: 60000
                    });

                    stopTimer = setTimeout(function () {
                        stopLocating(bestAccuracy === Infinity
                            ? 'Still couldn’t get a location — drag the pin to set it manually.'
                            : null);
                    }, MAX_WAIT_MS);
                });
            }

            // Recentre on area change (only while the user hasn't dropped a pin yet).
            var areaSelect = document.querySelector('select[name="area_id"]');
            if (areaSelect) {
                if (wireControls) areaSelect.addEventListener('change', function () {
                    var c = areaCentroids[areaSelect.value];
                    if (c && !latInput.value) { rootEl._picker.setView(c[0], c[1], 14); }
                });
                if (!hasPin && areaCentroids[areaSelect.value]) {
                    var c0 = areaCentroids[areaSelect.value];
                    map.setView(c0[0], c0[1], 13);
                }
            }

            // Recalculate size on first reveal and on window resize (Leaflet only
            // needs this; it's a no-op for Google).
            setTimeout(function () { map.refresh(); }, 200);
            if (wireControls) {
                window.addEventListener('resize', function () { rootEl._picker && rootEl._picker.refresh(); });
                if ('IntersectionObserver' in window) {
                    var io = new IntersectionObserver(function (entries) {
                        entries.forEach(function (e) {
                            if (e.isIntersecting && rootEl._picker) { rootEl._picker.refresh(); }
                        });
                    }, { threshold: 0.1 });
                    io.observe(container);
                }
            }
            if (map.raw && window.L && map.raw instanceof L.Map) rootEl._leafletMap = map.raw;
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.location-picker').forEach(window.initLocationPicker);
        });
        </script>
    @endpush
@endonce
