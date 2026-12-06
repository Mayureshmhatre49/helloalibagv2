@extends('layouts.admin')
@section('page-title', 'Analytics')

@section('page-actions')
    <div class="inline-flex rounded-lg border border-border-light bg-white p-0.5 text-sm font-semibold">
        @foreach($periods as $p)
            <a href="{{ route('admin.analytics', ['days' => $p]) }}"
               class="px-3 py-1.5 rounded-md {{ $p === $days ? 'bg-primary text-white' : 'text-slate-600 hover:bg-slate-50' }}">{{ $p }} days</a>
        @endforeach
    </div>
@endsection

@php
    // "+12% vs previous 28 days" badge. null = no previous data to compare with.
    $change = function (array $m) use ($days) {
        if ($m['change'] === null) {
            return '<span class="text-xs text-slate-400">no earlier data</span>';
        }
        $up = $m['change'] >= 0;
        $cls = $m['change'] == 0 ? 'text-slate-500' : ($up ? 'text-emerald-600' : 'text-red-600');
        return '<span class="text-xs font-semibold '.$cls.'">'.($up ? '+' : '').$m['change'].'%</span>'
             . ' <span class="text-xs text-slate-400">vs previous '.$days.' days ('.number_format($m['previous']).')</span>';
    };
    $card = 'bg-white rounded-2xl border border-border-light p-5 shadow-sm';
    $h2 = 'text-base font-bold text-slate-900 flex items-center gap-2 mb-4';
@endphp

@section('content')
<p class="text-sm text-text-secondary -mt-2 mb-6">
    Last {{ $days }} days. Website traffic and Google Search come from Google; everything else from the site's own records.
    @if(($traffic['fetched_at'] ?? null) || ($search['fetched_at'] ?? null))
        Google numbers updated {{ ($traffic['fetched_at'] ?? $search['fetched_at'])->diffForHumans() }} ·
        <a href="{{ route('admin.analytics', ['days' => $days, 'refresh' => 1]) }}" class="font-semibold text-primary hover:underline">Refresh</a>
    @endif
</p>

{{-- ── To do ─────────────────────────────────────────────────────────── --}}
<h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-[20px] text-amber-500">checklist</span> Needs your attention</h2>
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 mb-8">
    @foreach($todo as $t)
        <a href="{{ $t['route'] }}" class="{{ $card }} !p-4 hover:shadow-md transition-shadow {{ $t['count'] > 0 ? 'ring-1 ring-amber-200' : '' }}">
            <span class="material-symbols-outlined text-[20px] {{ $t['count'] > 0 ? 'text-amber-500' : 'text-slate-300' }}">{{ $t['icon'] }}</span>
            <p class="text-2xl font-bold mt-1 {{ $t['count'] > 0 ? 'text-slate-900' : 'text-slate-400' }}">{{ $t['count'] }}</p>
            <p class="text-xs text-text-secondary leading-snug mt-0.5">{{ $t['label'] }}</p>
        </a>
    @endforeach
</div>

{{-- ── Google ─────────────────────────────────────────────────────────── --}}
@include('admin.analytics._traffic')
@include('admin.analytics._search')

{{-- ── Leads ─────────────────────────────────────────────────────────── --}}
<h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-[20px] text-primary">trending_up</span> Visitors to leads</h2>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">All leads</p>
        <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($leads['total']['value']) }}</p>
        <p class="mt-1">{!! $change($leads['total']) !!}</p>
    </div>
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">WhatsApp taps</p>
        <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($leads['whatsapp']['value']) }}</p>
        <p class="mt-1">{!! $change($leads['whatsapp']) !!}</p>
    </div>
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Call taps</p>
        <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($leads['calls']['value']) }}</p>
        <p class="mt-1">{!! $change($leads['calls']) !!}</p>
    </div>
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Enquiries sent</p>
        <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($leads['enquiries']['value']) }}</p>
        <p class="mt-1">{!! $change($leads['enquiries']) !!}</p>
    </div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Listing page views</p>
        <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($leads['views']['value']) }}</p>
        <p class="mt-1">{!! $change($leads['views']) !!}</p>
    </div>
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Leads per 100 views</p>
        <p class="text-3xl font-bold text-slate-900 mt-1">{{ $leads['total_rate'] !== null ? $leads['total_rate'] : '—' }}</p>
        <p class="mt-1 text-xs text-slate-400">WhatsApp, call and enquiry together</p>
    </div>
    <div class="{{ $card }}">
        <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Enquiries per 100 views</p>
        <p class="text-3xl font-bold text-slate-900 mt-1">{{ $leads['rate'] !== null ? $leads['rate'] : '—' }}</p>
        <p class="mt-1 text-xs text-slate-400">Taps are counted by our own server, so they include visitors who declined cookies</p>
    </div>
</div>
<div class="{{ $card }} mb-8">
    <div id="dailyChart" class="h-64" aria-label="Daily listing views and enquiries"></div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
    <div class="{{ $card }} xl:col-span-2 overflow-x-auto">
        <h3 class="font-bold text-slate-900 mb-3">Top listings</h3>
        @if(count($topListings))
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-text-secondary uppercase tracking-wider border-b border-border-light">
                        <th class="py-2 pr-3 font-semibold">Listing</th>
                        <th class="py-2 px-3 font-semibold text-right">Views</th>
                        <th class="py-2 px-3 font-semibold text-right">Enquiries</th>
                        <th class="py-2 pl-3 font-semibold text-right">Per 100 views</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topListings as $row)
                        <tr class="border-b border-slate-50 last:border-0">
                            <td class="py-2.5 pr-3">
                                <a href="{{ route('admin.listings.edit', $row['listing']) }}" class="font-semibold text-slate-900 hover:text-primary">{{ $row['listing']->title }}</a>
                                <span class="block text-xs text-text-secondary">{{ $row['listing']->category?->name }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-right tabular-nums">{{ number_format($row['views']) }}</td>
                            <td class="py-2.5 px-3 text-right tabular-nums">{{ number_format($row['enquiries']) }}</td>
                            <td class="py-2.5 pl-3 text-right tabular-nums">{{ $row['rate'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="text-sm text-text-secondary">No listing views or enquiries in this period yet.</p>
        @endif
    </div>
    <div class="{{ $card }}">
        <h3 class="font-bold text-slate-900 mb-3">Enquiries by category</h3>
        @php $maxCat = max([1, ...array_values($byCategory)]); @endphp
        @forelse($byCategory as $name => $n)
            <div class="mb-3">
                <div class="flex justify-between text-sm"><span class="text-slate-700">{{ $name }}</span><span class="font-semibold tabular-nums">{{ $n }}</span></div>
                <div class="h-2 rounded-full bg-slate-100 mt-1"><div class="h-2 rounded-full bg-primary" style="width: {{ round($n / $maxCat * 100) }}%"></div></div>
            </div>
        @empty
            <p class="text-sm text-text-secondary">No enquiries in this period yet.</p>
        @endforelse
    </div>
</div>

{{-- ── Supply and revenue ───────────────────────────────────────────── --}}
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
    <div class="{{ $card }}">
        <h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-[20px] text-emerald-600">storefront</span> Businesses and members</h2>
        <dl class="grid grid-cols-2 gap-4">
            <div><dt class="text-xs text-text-secondary">New members</dt><dd class="text-2xl font-bold">{{ $supply['new_users']['value'] }}</dd><dd>{!! $change($supply['new_users']) !!}</dd></div>
            <div><dt class="text-xs text-text-secondary">New business owners</dt><dd class="text-2xl font-bold">{{ $supply['new_owners']['value'] }}</dd><dd>{!! $change($supply['new_owners']) !!}</dd></div>
            <div><dt class="text-xs text-text-secondary">Listings submitted</dt><dd class="text-2xl font-bold">{{ $supply['new_listings']['value'] }}</dd><dd>{!! $change($supply['new_listings']) !!}</dd></div>
            <div><dt class="text-xs text-text-secondary">Live listings</dt><dd class="text-2xl font-bold">{{ $supply['live'] }}</dd><dd class="text-xs text-slate-400">{{ $supply['verified'] }} verified</dd></div>
        </dl>
        @if(count($supply['live_by_category']))
            <p class="text-xs text-text-secondary mt-5 mb-2">Live listings by category</p>
            <div class="flex flex-wrap gap-2">
                @foreach($supply['live_by_category'] as $name => $n)
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $name }} · {{ $n }}</span>
                @endforeach
            </div>
        @endif
    </div>
    <div class="{{ $card }}">
        <h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-[20px] text-indigo-600">payments</span> Revenue signals</h2>
        <dl class="grid grid-cols-2 gap-4">
            <div><dt class="text-xs text-text-secondary">"Interested in a plan" leads</dt><dd class="text-2xl font-bold">{{ $revenue['plan_interest']['value'] }}</dd><dd>{!! $change($revenue['plan_interest']) !!}</dd></div>
            <div><dt class="text-xs text-text-secondary">Plan leads, all time</dt><dd class="text-2xl font-bold">{{ $revenue['plan_interest_total'] }}</dd>
                <dd class="text-xs text-slate-400">@foreach($revenue['plan_interest_by_plan'] as $plan => $n){{ ucfirst($plan) }} {{ $n }}@if(!$loop->last) · @endif @endforeach</dd></div>
            <div><dt class="text-xs text-text-secondary">Paid listings live</dt><dd class="text-2xl font-bold">{{ $revenue['paid_listings'] }}</dd></div>
            <div><dt class="text-xs text-text-secondary">Newsletter subscribers</dt><dd class="text-2xl font-bold">{{ $revenue['newsletter'] }}</dd><dd>{!! $change($revenue['newsletter_new']) !!}</dd></div>
        </dl>
    </div>
</div>

{{-- ── Costs ─────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
    <div class="{{ $card }}">
        <h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-[20px] text-slate-500">receipt_long</span> Running costs this month</h2>
        @if($costs['ai'])
            <p class="text-sm"><span class="font-semibold">AI writing assistant:</span> ${{ number_format($costs['ai']['month'], 4) }} ({{ $costs['ai']['month_calls'] }} {{ Str::plural('draft', $costs['ai']['month_calls']) }}), today ${{ number_format($costs['ai']['today'], 4) }}</p>
        @endif
        <p class="text-sm {{ $costs['ai'] ? 'mt-2' : '' }}"><span class="font-semibold">Map API calls:</span>
            @forelse($costs['map_hits'] as $type => $n){{ str_replace('_', ' ', $type) }} {{ number_format($n) }}@if(!$loop->last) · @endif @empty none @endforelse
        </p>
        <p class="text-sm mt-2"><span class="font-semibold">Google Analytics and Search Console:</span> free</p>
    </div>
    <div class="{{ $card }} xl:col-span-2">
        <h2 class="{{ $h2 }}"><span class="material-symbols-outlined text-[20px] text-slate-500">open_in_new</span> Google tools</h2>
        <p class="text-sm text-slate-700">
            @if($gaId)
                <span class="inline-flex items-center gap-1 font-semibold text-emerald-700"><span class="material-symbols-outlined text-[16px]">check_circle</span> Google Analytics tag is on</span> ({{ $gaId }}).
            @else
                <span class="font-semibold text-amber-700">Google Analytics tag is off.</span> Add <code class="text-xs bg-slate-100 px-1 rounded">GA4_MEASUREMENT_ID</code> to the server's .env to switch it on.
            @endif
        </p>
        <div class="flex flex-wrap gap-4 mt-3">
            <a href="https://analytics.google.com/" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline">Google Analytics <span class="material-symbols-outlined text-[16px]">open_in_new</span></a>
            <a href="https://search.google.com/search-console" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline">Search Console <span class="material-symbols-outlined text-[16px]">open_in_new</span></a>
            <a href="https://business.google.com/" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline">Google Business Profile <span class="material-symbols-outlined text-[16px]">open_in_new</span></a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.ApexCharts) return;
    var d = @json($daily);
    var narrow = window.innerWidth < 640;
    new ApexCharts(document.querySelector('#dailyChart'), {
        chart: { height: 256, type: 'line', toolbar: { show: false }, fontFamily: 'inherit' },
        series: [
            { name: 'Listing views', type: 'column', data: d.views },
            { name: 'Enquiries', type: 'line', data: d.enquiries }
        ],
        labels: d.labels,
        colors: ['#93c5fd', '#0f766e'],
        stroke: { width: [0, 3], curve: 'smooth' },
        dataLabels: { enabled: false },
        legend: { position: 'top', horizontalAlign: 'left' },
        grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
        xaxis: { tickAmount: Math.min(d.labels.length, narrow ? 4 : 10), labels: { rotate: 0, hideOverlappingLabels: true, style: { fontSize: '11px' } } },
        yaxis: [
            { title: { text: narrow ? '' : 'Views' }, min: 0, forceNiceScale: true, labels: { formatter: function (v) { return Math.round(v); } } },
            { opposite: true, title: { text: narrow ? '' : 'Enquiries' }, min: 0, forceNiceScale: true, labels: { formatter: function (v) { return Math.round(v); } } }
        ]
    }).render();

    // Google charts: two series on separate axes, same look as above.
    function twoSeries(el, d, a, b, colors) {
        if (!document.querySelector(el)) return;
        new ApexCharts(document.querySelector(el), {
            chart: { height: 256, type: 'line', toolbar: { show: false }, fontFamily: 'inherit' },
            series: [
                { name: a.name, type: 'column', data: d[a.key] },
                { name: b.name, type: 'line', data: d[b.key] }
            ],
            labels: d.labels,
            colors: colors,
            stroke: { width: [0, 3], curve: 'smooth' },
            dataLabels: { enabled: false },
            legend: { position: 'top', horizontalAlign: 'left' },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
            xaxis: { tickAmount: Math.min(d.labels.length, narrow ? 4 : 10), labels: { rotate: 0, hideOverlappingLabels: true, style: { fontSize: '11px' } } },
            yaxis: [
                { title: { text: narrow ? '' : a.name }, min: 0, forceNiceScale: true, labels: { formatter: function (v) { return Math.round(v); } } },
                { opposite: true, title: { text: narrow ? '' : b.name }, min: 0, forceNiceScale: true, labels: { formatter: function (v) { return Math.round(v); } } }
            ]
        }).render();
    }
    @if(isset($traffic['data']))
        twoSeries('#trafficChart', @json($traffic['data']['daily']), { name: 'Visits', key: 'sessions' }, { name: 'Visitors', key: 'users' }, ['#fdba74', '#c2410c']);
    @endif
    @if(isset($search['data']))
        twoSeries('#searchChart', @json($search['data']['daily']), { name: 'Shown in Google', key: 'impressions' }, { name: 'Clicks', key: 'clicks' }, ['#bae6fd', '#0369a1']);
    @endif
});
</script>
@endsection
