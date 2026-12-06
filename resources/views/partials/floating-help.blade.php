{{--
    Bottom-right help stack on every public page:
    - "Ask AI": Hello Alibaug's AI assistant (App\Services\Ai\SiteAssistant).
      AI_SITE_ASSISTANT=false hides it.
    - "Chat with us": WhatsApp to Hello Alibaug's own number, with a message
      already saying it came from HelloAlibaug.com (App\Support\SiteChat).
      Not on a listing's own page, where the WhatsApp/Call buttons reach that
      business; a second green button there would send people to us instead.
    On listing pages the stack sits above the phone-only contact bar.
--}}
@php
    $onListing = request()->routeIs('listing.show');
    $showChat = \App\Support\SiteChat::enabled() && ! $onListing;
    $showAi = app(\App\Services\Ai\SiteAssistant::class)->isAvailable();
    $chatUrl = \App\Support\SiteChat::url();
@endphp
@if($showChat || $showAi)
<div @if($showAi) x-data="haAssistant({ url: @js(route('assistant.chat', [], false)), token: @js(csrf_token()) })" @endif class="print:hidden">
    <div @if($showAi) x-show="!open" @endif
         style="margin-bottom: env(safe-area-inset-bottom, 0px);"
         class="fixed right-4 sm:right-6 z-40 flex flex-col items-end gap-3 {{ $onListing ? 'bottom-24 lg:bottom-6' : 'bottom-4 sm:bottom-6' }}">
        @if($showAi)
        <button type="button" @click="toggle()" data-ai-open
                aria-label="Ask Hello Alibaug's AI assistant"
                class="flex items-center gap-2 rounded-full bg-primary text-white shadow-lg shadow-black/20 hover:brightness-110 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/40 transition p-3.5 sm:px-5 sm:py-3">
            <span class="material-symbols-outlined text-[24px] leading-none" aria-hidden="true">auto_awesome</span>
            <span class="hidden sm:inline text-sm font-semibold">Ask AI</span>
        </button>
        @endif
        @if($showChat)
        <a href="{{ $chatUrl }}" target="_blank" rel="noopener" data-site-chat
           aria-label="Chat with Hello Alibaug on WhatsApp"
           class="flex items-center gap-2 rounded-full bg-[#25D366] text-white shadow-lg shadow-black/20 hover:bg-[#1da851] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#25D366]/40 transition-colors p-3.5 sm:px-5 sm:py-3">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6 shrink-0" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            <span class="hidden sm:inline text-sm font-semibold">Chat with us</span>
        </a>
        @endif
    </div>

    @if($showAi)
    {{-- Chat panel: a bottom sheet on phones, a card on larger screens. --}}
    {{-- On phones, tapping the dimmed page above the sheet closes it. --}}
    <div x-show="open" x-cloak style="display:none" x-transition.opacity.duration.150ms
         @click="toggle()" aria-hidden="true" class="fixed inset-0 z-[10000] bg-black/30 sm:hidden"></div>
    <section x-show="open" x-cloak style="display:none"
             x-transition.opacity.duration.150ms
             @keydown.escape.window="open && toggle()"
             role="dialog" aria-modal="false" aria-labelledby="ha-ai-title"
             class="fixed z-[10001] inset-x-2 bottom-2 h-[78vh] sm:inset-x-auto sm:right-6 sm:bottom-6 sm:w-[24rem] sm:h-[34rem] max-h-[calc(100dvh-1rem)] sm:max-h-[calc(100dvh-3rem)] flex flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/10">
        <header class="flex items-start gap-3 bg-primary text-white px-4 py-3">
            <span class="material-symbols-outlined text-[22px] mt-0.5" aria-hidden="true">auto_awesome</span>
            <div class="flex-1 min-w-0">
                <h2 id="ha-ai-title" class="font-bold text-sm leading-tight">Ask Hello Alibaug</h2>
                <p class="text-[11px] text-white/80 leading-snug">AI assistant · answers can be wrong, so check details with the business</p>
            </div>
            <button type="button" x-show="msgs.length" @click="clear()" class="shrink-0 rounded-full border border-white/40 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-white/15" aria-label="Start a new chat">New chat</button>
            <button type="button" @click="toggle()" data-ai-close title="Close"
                    class="shrink-0 -mr-1 inline-flex items-center justify-center w-9 h-9 rounded-full bg-white/20 text-white hover:bg-white/30 focus:outline-none focus-visible:ring-2 focus-visible:ring-white" aria-label="Close the assistant">
                <span class="material-symbols-outlined text-[24px] leading-none font-bold" aria-hidden="true">close</span>
            </button>
        </header>

        <div x-ref="log" class="flex-1 overflow-y-auto px-4 py-4 space-y-3 text-sm bg-slate-50" aria-live="polite">
            <div class="max-w-[85%] rounded-2xl rounded-tl-sm bg-white border border-slate-200 px-3.5 py-2.5 text-slate-700">
                Hi! Ask me about places to stay or eat, getting to Alibaug, ferries, beaches or the weather.
            </div>
            <template x-if="!msgs.length">
                <div class="flex flex-wrap gap-2 pt-1">
                    <template x-for="s in suggestions" :key="s">
                        <button type="button" @click="ask(s)" x-text="s"
                                class="rounded-full border border-primary/30 bg-white px-3 py-1.5 text-xs font-semibold text-primary hover:bg-primary/5"></button>
                    </template>
                </div>
            </template>
            <template x-for="(m, i) in msgs" :key="i">
                <div :class="m.role === 'user' ? 'flex justify-end' : ''">
                    <div x-show="m.role === 'user'" x-text="m.content"
                         class="max-w-[85%] rounded-2xl rounded-tr-sm bg-primary text-white px-3.5 py-2.5 whitespace-pre-wrap break-words"></div>
                    <div x-show="m.role !== 'user'" x-html="render(m.content)"
                         class="max-w-[90%] rounded-2xl rounded-tl-sm bg-white border border-slate-200 px-3.5 py-2.5 text-slate-700 break-words [&_a]:text-primary [&_a]:font-semibold [&_a]:underline"></div>
                </div>
            </template>
            <div x-show="busy" class="flex items-center gap-1.5 text-slate-400 px-1" aria-label="The assistant is typing">
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce [animation-delay:150ms]"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-bounce [animation-delay:300ms]"></span>
            </div>
            <p x-show="error" x-text="error" class="text-xs text-red-600 px-1"></p>
        </div>

        <form @submit.prevent="ask()" class="border-t border-slate-200 bg-white p-3">
            <div class="flex items-end gap-2">
                <label for="ha-ai-q" class="sr-only">Your question</label>
                <textarea id="ha-ai-q" x-ref="q" x-model="input" rows="1" maxlength="500"
                          @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); ask(); }"
                          placeholder="Ask about Alibaug…"
                          class="flex-1 resize-none rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none max-h-28"></textarea>
                <button type="submit" :disabled="busy || !input.trim()"
                        class="rounded-xl bg-primary text-white p-2.5 disabled:opacity-40" aria-label="Send">
                    <span class="material-symbols-outlined text-[20px] leading-none" aria-hidden="true">send</span>
                </button>
            </div>
            <p class="mt-2 text-[11px] text-slate-500 leading-snug">
                Your questions go to our AI provider to answer them. We keep chats without your details to improve the site, so please don't share personal information.
                @if(\App\Support\SiteChat::enabled())
                    Prefer a person? <a href="{{ $chatUrl }}" target="_blank" rel="noopener" data-site-chat class="font-semibold text-[#128C7E] underline">Chat on WhatsApp</a>
                @endif
            </p>
        </form>
    </section>
    @endif
</div>

<script>
@if($showAi)
function haAssistant(cfg) {
    var STORE = 'haAiChat';
    var track = function (action) { window.haTrack && window.haTrack('ai_assistant', { action: action, page_path: location.pathname }); };
    return {
        open: false, busy: false, input: '', error: '', msgs: [], chatId: null,
        suggestions: ['Villas with a private pool', 'How do I get to Alibaug from Mumbai?', 'Where should we eat?'],
        init: function () {
            try { this.msgs = JSON.parse(sessionStorage.getItem(STORE) || '[]'); } catch (e) { this.msgs = []; }
            this.chatId = sessionStorage.getItem(STORE + 'Id');
            if (sessionStorage.getItem(STORE + 'Open') === '1') { this.open = true; this.scroll(); }
        },
        save: function () {
            try {
                sessionStorage.setItem(STORE, JSON.stringify(this.msgs.slice(-20)));
                sessionStorage.setItem(STORE + 'Open', this.open ? '1' : '0');
                if (this.chatId) sessionStorage.setItem(STORE + 'Id', this.chatId); else sessionStorage.removeItem(STORE + 'Id');
            } catch (e) {}
        },
        toggle: function () {
            this.open = !this.open;
            this.save();
            if (this.open) { track('open'); var self = this; this.$nextTick(function () { self.$refs.q && self.$refs.q.focus(); }); this.scroll(); }
        },
        clear: function () { this.msgs = []; this.error = ''; this.chatId = null; this.save(); },
        // Random id that only groups the turns of one chat; it says nothing about the visitor.
        newId: function () {
            if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) { var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); });
        },
        scroll: function () { var self = this; this.$nextTick(function () { var b = self.$refs.log; if (b) b.scrollTop = b.scrollHeight; }); },
        ask: function (text) {
            text = (typeof text === 'string' ? text : this.input).trim();
            if (!text || this.busy) return;
            if (text.length > 500) { this.error = 'Please keep it under 500 characters.'; return; }
            this.error = ''; this.input = '';
            if (!this.chatId) this.chatId = this.newId();
            this.msgs.push({ role: 'user', content: text });
            this.save(); this.busy = true; this.scroll(); track('ask');
            var self = this;
            fetch(cfg.url, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.token },
                body: JSON.stringify({ messages: this.msgs.slice(-12), page: location.pathname, chat: this.chatId })
            }).then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (d) {
                    if (r.ok && d.reply) { self.msgs.push({ role: 'assistant', content: d.reply }); self.save(); return; }
                    self.error = d.error || (r.status === 419 ? 'Please reload the page and try again.'
                        : r.status === 429 ? 'Too many questions at once. Please wait a minute.'
                        : 'Something went wrong. Please try again.');
                });
            }).catch(function () { self.error = 'Could not connect. Please try again.'; })
              .finally(function () { self.busy = false; self.scroll(); });
        },
        // Escape everything, then allow only links to pages on this site and **bold**.
        render: function (t) {
            var h = String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            h = h.replace(/\[([^\]\n]+)\]\((\/(?!\/)[^\s)]*)\)/g, '<a href="$2">$1</a>');
            h = h.replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>');
            h = h.replace(/^\s*[-*]\s+/gm, '• ');
            return h.replace(/\n/g, '<br>');
        }
    };
}
@endif
document.addEventListener('click', function (ev) {
    var a = ev.target.closest && ev.target.closest('[data-site-chat]');
    if (a && window.haTrack) window.haTrack('site_chat', { method: 'whatsapp', page_path: location.pathname });
});
</script>
@endif
