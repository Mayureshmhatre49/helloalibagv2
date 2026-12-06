{{--
    Google Analytics 4, loaded ONLY after the visitor clicks "Accept".
    Before that (or after "Decline") nothing is sent to Google.
    - part=head: tiny queue so any view can call haTrack('event', {...}) early.
    - part=body: consent banner, the loader, and events queued by controllers
      (App\Support\Analytics::queue) for this visitor.
    Not rendered at all for admins, or when GA4_MEASUREMENT_ID is empty.
--}}
@if(\App\Support\Analytics::shouldTrack())
@if(($part ?? 'head') === 'head')
<script>
    window.haQueue = window.haQueue || [];
    window.haTrack = window.haTrack || function (name, params) { window.haQueue.push([name, params || {}]); };
</script>
@else
@php $queuedEvents = \App\Support\Analytics::pull(); @endphp
<div id="ha-consent" role="dialog" aria-live="polite" aria-label="Cookie choice" hidden
     class="fixed inset-x-3 bottom-3 z-[100] mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-4 shadow-xl sm:inset-x-auto sm:left-1/2 sm:-translate-x-1/2 sm:w-[36rem]">
    <p class="text-sm text-slate-700">
        We'd like to use Google Analytics cookies to see which pages help visitors, so we can improve the guide.
        Nothing is shared until you accept. <a href="{{ route('page.privacy') }}" class="font-semibold text-primary underline">Privacy Policy</a>
    </p>
    <div class="mt-3 flex gap-2">
        <button type="button" data-ha-consent="granted" class="rounded-lg bg-primary px-4 py-2 text-sm font-bold text-white hover:opacity-90">Accept</button>
        <button type="button" data-ha-consent="denied" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Decline</button>
    </div>
</div>
<script>
(function () {
    var GA_ID = @json(config('services.ga4.measurement_id'));
    var KEY = 'ha_analytics_consent';
    var serverEvents = @json($queuedEvents);
    var banner = document.getElementById('ha-consent');
    var loaded = false;

    function choice() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
    function remember(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }

    function load() {
        if (loaded) return;
        loaded = true;
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        gtag('js', new Date());
        gtag('config', GA_ID);
        var s = document.createElement('script');
        s.async = true;
        s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(GA_ID);
        document.head.appendChild(s);

        // From here on, events go straight to GA.
        window.haTrack = function (name, params) { gtag('event', name, params || {}); };
        serverEvents.concat(window.haQueue || []).forEach(function (e) { window.haTrack(e[0], e[1]); });
        window.haQueue = [];
    }

    // Only a listing's own Call / WhatsApp buttons count as leads — they carry
    // data-lead="call|whatsapp". Other tel:/wa.me links (emergency numbers,
    // marketplace sellers, "share on WhatsApp") are not business leads.
    document.addEventListener('click', function (ev) {
        var a = ev.target.closest && ev.target.closest('[data-lead]');
        if (!a) return;
        var method = a.getAttribute('data-lead');
        if (method !== 'whatsapp' && method !== 'call') return;
        var ctx = Object.assign({}, window.haListing || {});
        if (!ctx.listing_name && a.getAttribute('data-lead-listing')) ctx.listing_name = a.getAttribute('data-lead-listing');
        window.haTrack('generate_lead', Object.assign({ method: method }, ctx));
    });

    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest && ev.target.closest('[data-ha-consent]');
        if (!btn) return;
        var v = btn.getAttribute('data-ha-consent');
        remember(v);
        banner.hidden = true;
        if (v === 'granted') load();
    });

    // Footer "Cookie settings" link reopens the choice.
    window.haCookieSettings = function () { banner.hidden = false; };

    var c = choice();
    if (c === 'granted') load();
    else if (c !== 'denied') banner.hidden = false;
})();
</script>
@endif
@endif
