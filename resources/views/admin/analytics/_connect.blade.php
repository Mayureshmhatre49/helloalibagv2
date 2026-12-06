{{-- What's still missing to show $what numbers here. Uses $google from the controller. --}}
<div class="{{ $card }} mb-8">
    <p class="text-sm text-slate-700"><span class="font-semibold text-amber-700">Not connected yet.</span> To show {{ $what }} numbers here, the server needs:</p>
    <ul class="mt-2 space-y-1 text-sm">
        <li class="flex items-start gap-2">
            <span class="material-symbols-outlined text-[18px] {{ $google['key_installed'] ? 'text-emerald-600' : 'text-slate-300' }}">{{ $google['key_installed'] ? 'check_circle' : 'radio_button_unchecked' }}</span>
            <span>A Google service account key file, with its path in <code class="text-xs bg-slate-100 px-1 rounded">GOOGLE_SERVICE_ACCOUNT_JSON</code>@if($google['email']) <span class="text-text-secondary">({{ $google['email'] }})</span>@endif</span>
        </li>
        @if($what === 'Google Analytics')
            <li class="flex items-start gap-2">
                <span class="material-symbols-outlined text-[18px] {{ $google['property_id'] ? 'text-emerald-600' : 'text-slate-300' }}">{{ $google['property_id'] ? 'check_circle' : 'radio_button_unchecked' }}</span>
                <span>The GA4 property number in <code class="text-xs bg-slate-100 px-1 rounded">GA4_PROPERTY_ID</code>, and the service account added to that property as a Viewer</span>
            </li>
        @else
            <li class="flex items-start gap-2">
                <span class="material-symbols-outlined text-[18px] {{ $google['site'] ? 'text-emerald-600' : 'text-slate-300' }}">{{ $google['site'] ? 'check_circle' : 'radio_button_unchecked' }}</span>
                <span>The Search Console property in <code class="text-xs bg-slate-100 px-1 rounded">SEARCH_CONSOLE_SITE</code> (for example <code class="text-xs bg-slate-100 px-1 rounded">sc-domain:helloalibaug.com</code>), and the service account added as a user there</span>
            </li>
        @endif
    </ul>
    <a href="{{ $what === 'Google Analytics' ? 'https://analytics.google.com/' : 'https://search.google.com/search-console' }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 mt-3 text-sm font-semibold text-primary hover:underline">Open {{ $what }} <span class="material-symbols-outlined text-[16px]">open_in_new</span></a>
</div>
