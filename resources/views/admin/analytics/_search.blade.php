{{-- Google Search numbers from the Search Console API. Uses $change, $card, $h2 from admin/analytics. --}}
<div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
    <h2 class="{{ $h2 }} !mb-0"><span class="material-symbols-outlined text-[20px] text-sky-600">travel_explore</span> Google Search</h2>
    <span class="text-xs text-text-secondary">From Search Console. Google's data runs about two days behind.</span>
</div>

@if($search === null)
    @include('admin.analytics._connect', ['what' => 'Search Console'])
@elseif(isset($search['error']))
    <div class="{{ $card }} mb-8 !border-amber-200 bg-amber-50">
        <p class="text-sm font-semibold text-amber-800 flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]">warning</span> Couldn't load Search Console numbers</p>
        <p class="text-sm text-amber-900 mt-1">{{ $search['error'] }}</p>
    </div>
@else
    @php $s = $search['data']; @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <div class="{{ $card }}">
            <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Clicks from Google</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($s['totals']['clicks']['value']) }}</p>
            <p class="mt-1">{!! $change($s['totals']['clicks']) !!}</p>
        </div>
        <div class="{{ $card }}">
            <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Times shown in Google</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($s['totals']['impressions']['value']) }}</p>
            <p class="mt-1">{!! $change($s['totals']['impressions']) !!}</p>
        </div>
        <div class="{{ $card }}">
            <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Click rate</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ $s['totals']['ctr'] !== null ? $s['totals']['ctr'].'%' : '—' }}</p>
            <p class="mt-1 text-xs text-slate-400">of people who saw you, clicked</p>
        </div>
        <div class="{{ $card }}">
            <p class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Average position</p>
            <p class="text-3xl font-bold text-slate-900 mt-1">{{ $s['totals']['position'] ?? '—' }}</p>
            <p class="mt-1 text-xs text-slate-400">
                lower is better
                @if($s['totals']['previous_position'] !== null) · was {{ $s['totals']['previous_position'] }} @endif
            </p>
        </div>
    </div>
    <div class="{{ $card }} mb-6">
        <div id="searchChart" class="h-64" aria-label="Daily clicks and impressions from Google Search"></div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
        @foreach(['queries' => 'Top search terms', 'pages' => 'Top pages in Google'] as $key => $title)
            <div class="{{ $card }} overflow-x-auto">
                <h3 class="font-bold text-slate-900 mb-3">{{ $title }}</h3>
                @if(count($s[$key]))
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-text-secondary uppercase tracking-wider border-b border-border-light">
                                <th class="py-2 pr-3 font-semibold">{{ $key === 'queries' ? 'Search term' : 'Page' }}</th>
                                <th class="py-2 px-2 font-semibold text-right">Clicks</th>
                                <th class="py-2 px-2 font-semibold text-right hidden sm:table-cell">Shown</th>
                                <th class="py-2 pl-2 font-semibold text-right">Position</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($s[$key] as $r)
                                <tr class="border-b border-slate-50 last:border-0">
                                    <td class="py-2.5 pr-3 max-w-[11rem] sm:max-w-[16rem] truncate">
                                        @if($key === 'pages')
                                            <a href="{{ $r['key'] }}" target="_blank" rel="noopener" class="text-slate-900 hover:text-primary">{{ parse_url($r['key'], PHP_URL_PATH) ?: '/' }}</a>
                                        @else
                                            {{ $r['key'] }}
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-2 text-right tabular-nums">{{ number_format($r['clicks']) }}</td>
                                    <td class="py-2.5 px-2 text-right tabular-nums hidden sm:table-cell">{{ number_format($r['impressions']) }}</td>
                                    <td class="py-2.5 pl-2 text-right tabular-nums">{{ $r['position'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="text-sm text-text-secondary">Nothing from Google Search in this period yet.</p>
                @endif
            </div>
        @endforeach
    </div>
@endif
