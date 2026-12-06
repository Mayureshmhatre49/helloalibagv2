{{-- Website traffic from the GA4 Data API. Uses $change, $card, $h2 from admin/analytics. --}}
<div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
    <h2 class="{{ $h2 }} !mb-0"><span class="material-symbols-outlined text-[20px] text-orange-500">monitoring</span> Website traffic</h2>
    <span class="text-xs text-text-secondary">From Google Analytics. Visitors who declined cookies are not counted.</span>
</div>

@if($traffic === null)
    @include('admin.analytics._connect', ['what' => 'Google Analytics'])
@elseif(isset($traffic['error']))
    <div class="{{ $card }} mb-8 !border-amber-200 bg-amber-50">
        <p class="text-sm font-semibold text-amber-800 flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">warning</span> Couldn't load Google Analytics numbers</p>
        <p class="text-sm text-amber-900 mt-1">{{ $traffic['error'] }}</p>
    </div>
@else
    @php
        $t = $traffic['data'];
        $secs = $t['totals']['avg_engagement_seconds'];
        $maxChannel = max([1, ...array_values($t['channels'])]);
        $maxDevice = max([1, ...array_values($t['devices'])]);
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div class="{{ $card }}">
            <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Visitors</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($t['totals']['users']['value']) }}</p>
            <p class="mt-1">{!! $change($t['totals']['users']) !!}</p>
        </div>
        <div class="{{ $card }}">
            <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Visits</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($t['totals']['sessions']['value']) }}</p>
            <p class="mt-1">{!! $change($t['totals']['sessions']) !!}</p>
        </div>
        <div class="{{ $card }}">
            <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Pages viewed</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($t['totals']['pageviews']['value']) }}</p>
            <p class="mt-1">{!! $change($t['totals']['pageviews']) !!}</p>
        </div>
        <div class="{{ $card }}">
            <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Time on site</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ intdiv($secs, 60) }}m {{ $secs % 60 }}s</p>
            <p class="mt-1 text-xs text-slate-400">per visitor · {{ $t['totals']['engagement_rate'] }}% of visits engaged</p>
        </div>
    </div>
    <div class="{{ $card }} mb-6">
        <div id="trafficChart" class="h-64" aria-label="Daily visitors and visits"></div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 mb-3">How visitors find you</h3>
            @forelse($t['channels'] as $name => $n)
                <div class="mb-3">
                    <div class="flex justify-between text-sm"><span class="text-slate-700">{{ $name }}</span><span class="font-semibold tabular-nums">{{ number_format($n) }}</span></div>
                    <div class="h-2 rounded-full bg-slate-100 mt-1"><div class="h-2 rounded-full bg-orange-400" style="width: {{ round($n / $maxChannel * 100) }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-text-secondary">No visits in this period yet.</p>
            @endforelse
            @if(count($t['sources']))
                <p class="text-xs text-text-secondary mt-4 mb-2">Top sources (visits)</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($t['sources'] as $name => $n)
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $name }} · {{ number_format($n) }}</span>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="{{ $card }} xl:col-span-2 overflow-x-auto">
            <h3 class="font-bold text-slate-900 mb-3">Most viewed pages</h3>
            @if(count($t['pages']))
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-text-secondary uppercase tracking-wider border-b border-border-light">
                            <th class="py-2 pr-3 font-semibold">Page</th>
                            <th class="py-2 px-3 font-semibold text-right">Views</th>
                            <th class="py-2 pl-3 font-semibold text-right">Visitors</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($t['pages'] as $p)
                            <tr class="border-b border-slate-50 last:border-0">
                                <td class="py-2.5 pr-3 max-w-xs truncate"><a href="{{ url($p['path']) }}" target="_blank" rel="noopener" class="text-slate-900 hover:text-primary">{{ $p['path'] }}</a></td>
                                <td class="py-2.5 px-3 text-right tabular-nums">{{ number_format($p['views']) }}</td>
                                <td class="py-2.5 pl-3 text-right tabular-nums">{{ number_format($p['users']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="text-sm text-text-secondary">No page views in this period yet.</p>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
        <div class="{{ $card }} xl:col-span-2 overflow-x-auto">
            <h3 class="font-bold text-slate-900 mb-1">Actions visitors took</h3>
            <p class="text-xs text-text-secondary mb-3">Only from visitors who accepted cookies, so usually lower than the site's own counts below.</p>
            <table class="w-full text-sm">
                <tbody>
                    @foreach($t['events'] as $e)
                        <tr class="border-b border-slate-50 last:border-0">
                            <td class="py-2 pr-3 text-slate-700">{{ $e['label'] }}</td>
                            <td class="py-2 px-3 text-right font-semibold tabular-nums">{{ number_format($e['value']) }}</td>
                            <td class="py-2 pl-3 text-right whitespace-nowrap">{!! $change($e) !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if($t['lead_methods'] !== null && count($t['lead_methods']))
                <p class="text-xs text-text-secondary mt-4 mb-2">Leads by type</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($t['lead_methods'] as $method => $n)
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">{{ ['whatsapp' => 'WhatsApp', 'call' => 'Call', 'enquiry' => 'Enquiry form'][$method] ?? ucfirst($method) }} · {{ number_format($n) }}</span>
                    @endforeach
                </div>
            @endif
            @if($t['lead_listings'] !== null && count($t['lead_listings']))
                <p class="text-xs text-text-secondary mt-4 mb-2">Listings getting the most leads</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($t['lead_listings'] as $name => $n)
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $name }} · {{ number_format($n) }}</span>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="{{ $card }}">
            <h3 class="font-bold text-slate-900 mb-3">Devices</h3>
            @forelse($t['devices'] as $name => $n)
                <div class="mb-3">
                    <div class="flex justify-between text-sm"><span class="text-slate-700">{{ ucfirst($name) }}</span><span class="font-semibold tabular-nums">{{ number_format($n) }}</span></div>
                    <div class="h-2 rounded-full bg-slate-100 mt-1"><div class="h-2 rounded-full bg-sky-400" style="width: {{ round($n / $maxDevice * 100) }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-text-secondary">No visitors yet.</p>
            @endforelse
            @if(count($t['cities']))
                <h3 class="font-bold text-slate-900 mt-5 mb-2">Cities</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($t['cities'] as $name => $n)
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $name }} · {{ number_format($n) }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
