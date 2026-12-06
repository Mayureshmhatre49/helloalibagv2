{{--
    First-party lead counter: a tap on a listing's own Call / WhatsApp button
    (data-lead="call|whatsapp" data-lead-id="{listing id}") is sent to our server
    with navigator.sendBeacon. No cookie, consent or CSRF token needed, and it
    doesn't delay the tap. Only the listing, the method and the page path are
    sent. Google Analytics' generate_lead (partials/analytics) is separate.
--}}
<script>
(function () {
    var url = @json(route('leads.store', [], false));
    document.addEventListener('click', function (ev) {
        var a = ev.target.closest && ev.target.closest('[data-lead][data-lead-id]');
        if (!a) return;
        var method = a.getAttribute('data-lead');
        if (method !== 'whatsapp' && method !== 'call') return;
        var body = new FormData();
        body.append('listing', a.getAttribute('data-lead-id'));
        body.append('method', method);
        body.append('path', location.pathname);
        try {
            if (navigator.sendBeacon && navigator.sendBeacon(url, body)) return;
            fetch(url, { method: 'POST', body: body, keepalive: true, credentials: 'same-origin' }).catch(function () {});
        } catch (e) {}
    });
})();
</script>
