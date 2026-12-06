@extends('layouts.dashboard')
@section('page-title', 'Dashboard')

@section('content')

@if($totalListings == 0)
    <div class="bg-white rounded-3xl border border-border-light p-12 text-center max-w-2xl mx-auto mt-10 shadow-sm">
        <div class="size-20 bg-primary/10 text-primary rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-4xl">storefront</span>
        </div>
        <h2 class="text-3xl font-serif font-bold text-slate-900 mb-4">Welcome to Hello Alibaug!</h2>
        <p class="text-slate-500 mb-8 text-lg">You don't have any listings yet. Create your first listing to get your own page on Hello Alibaug.</p>
        <a href="{{ route('owner.onboarding.start') }}" class="inline-flex items-center gap-2 bg-primary hover:bg-primary/90 text-white px-8 py-4 rounded-xl font-bold transition-all shadow-lg shadow-primary/20 text-lg">
            <span class="material-symbols-outlined font-normal">add_circle</span>
            Add Your First Listing
        </a>
    </div>
@elseif($totalListings > 0 && $approvedListings == 0)
    <div class="bg-white rounded-3xl border border-border-light p-12 text-center max-w-2xl mx-auto mt-10 shadow-sm">
        <div class="size-20 bg-amber-100 text-amber-500 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-4xl">hourglass_empty</span>
        </div>
        <h2 class="text-3xl font-serif font-bold text-slate-900 mb-4">Registration Complete!</h2>
        <p class="text-slate-500 mb-8 text-lg">Your listing is currently pending approval. Our team will review it shortly.</p>
        <a href="{{ route('owner.listings.index') }}" class="inline-flex items-center gap-2 bg-background-light text-text-main px-8 py-3 rounded-xl font-medium hover:bg-gray-200 transition-colors">
            View My Listings
        </a>
    </div>
@else
    {{-- Metrics Row 1 --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-border-light p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="material-symbols-outlined text-primary bg-primary/10 p-2 rounded-xl">list</span>
            </div>
            <p class="text-2xl font-bold text-text-main">{{ $totalListings }}</p>
            <p class="text-sm text-text-secondary">Total Listings</p>
        </div>
        <div class="bg-white rounded-2xl border border-border-light p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="material-symbols-outlined text-blue-600 bg-blue-50 p-2 rounded-xl">visibility</span>
            </div>
            <p class="text-2xl font-bold text-text-main">{{ number_format($totalViews) }}</p>
            <p class="text-sm text-text-secondary">Total Views</p>
        </div>
        <div class="bg-white rounded-2xl border border-border-light p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="material-symbols-outlined text-purple-600 bg-purple-50 p-2 rounded-xl">mail</span>
                @if($newInquiries > 0)
                    <span class="bg-red-500 text-white text-[10px] px-2 py-0.5 rounded-full font-bold">{{ $newInquiries }} new</span>
                @endif
            </div>
            <p class="text-2xl font-bold text-text-main">{{ $totalInquiries }}</p>
            <p class="text-sm text-text-secondary">Inquiries</p>
        </div>
        <div class="bg-white rounded-2xl border border-border-light p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="material-symbols-outlined text-amber-500 bg-amber-50 p-2 rounded-xl">star</span>
            </div>
            <p class="text-2xl font-bold text-text-main">{{ $avgRating ? number_format($avgRating, 1) : '—' }}</p>
            <p class="text-sm text-text-secondary">Avg Rating ({{ $totalReviews }} reviews)</p>
        </div>
        <div class="bg-white rounded-2xl border border-border-light p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="material-symbols-outlined text-green-600 bg-green-50 p-2 rounded-xl">book_online</span>
                @if($pendingBookings > 0)
                    <span class="bg-red-500 text-white text-[10px] px-2 py-0.5 rounded-full font-bold">{{ $pendingBookings }} new</span>
                @endif
            </div>
            <a href="{{ route('owner.bookings.index') }}" class="block">
                <p class="text-2xl font-bold text-text-main">{{ $pendingBookings }}</p>
                <p class="text-sm text-text-secondary">Pending Bookings</p>
            </a>
        </div>
    </div>

    {{-- Analytics Chart --}}
    <div class="bg-white rounded-2xl border border-border-light p-6 mb-6" id="tour-analytics">
        <h3 class="text-sm font-bold text-text-main mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-primary text-[18px]">bar_chart</span>
            Views — Last 30 Days
        </h3>
        @if($hasViewHistory)
            <canvas id="viewsChart" height="90"></canvas>
        @else
            <div class="text-center py-10">
                <span class="material-symbols-outlined text-4xl text-slate-200 mb-2 block">timeline</span>
                <p class="text-sm font-semibold text-slate-600">No views recorded in the last 30 days</p>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                    Daily view tracking is new, so this fills in as visitors browse your listings. Approved listings appear in search and on the map.
                </p>
            </div>
        @endif
    </div>

    {{-- Leads: WhatsApp / call taps (our own count, no cookies) + enquiries --}}
    <div class="bg-white rounded-2xl border border-border-light p-6 mb-6" id="owner-leads">
        <h3 class="text-sm font-bold text-text-main mb-1 flex items-center gap-2">
            <span class="material-symbols-outlined text-primary text-[18px]">call</span>
            Leads — Last 30 Days
        </h3>
        <p class="text-xs text-text-secondary mb-4">Taps on your listing's WhatsApp and Call buttons, plus enquiries sent through the form. A tap shows interest; we can't see whether the chat or call went ahead.</p>
        @if($leadsByListing->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-text-secondary border-b border-border-light">
                            <th class="py-2 pr-3 font-semibold">Listing</th>
                            <th class="py-2 px-3 font-semibold text-right">WhatsApp</th>
                            <th class="py-2 px-3 font-semibold text-right">Calls</th>
                            <th class="py-2 px-3 font-semibold text-right">Enquiries</th>
                            <th class="py-2 pl-3 font-semibold text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($leadsByListing as $row)
                            <tr class="border-b border-border-light/60 last:border-0">
                                <td class="py-2.5 pr-3 font-medium text-text-main">{{ $row['listing']->title }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums">{{ number_format($row['whatsapp']) }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums">{{ number_format($row['call']) }}</td>
                                <td class="py-2.5 px-3 text-right tabular-nums">{{ number_format($row['enquiry']) }}</td>
                                <td class="py-2.5 pl-3 text-right tabular-nums font-bold">{{ number_format($row['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-sm text-text-secondary py-4 text-center">No leads in the last 30 days yet. WhatsApp and call taps are counted from now on.</p>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Top Listing --}}
        @if($topListing)
        <div class="bg-white rounded-2xl border border-border-light p-6">
            <h3 class="text-sm font-bold text-text-main mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[18px]">trending_up</span>
                Top Performing Listing
            </h3>
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-xl overflow-hidden bg-gray-100 flex-shrink-0">
                    @if($topListing->getPrimaryImageUrl())
                        <img src="{{ $topListing->getPrimaryImageUrl() }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-gray-300"><span class="material-symbols-outlined">image</span></div>
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="font-semibold text-text-main truncate">{{ $topListing->title }}</h4>
                    <div class="flex items-center gap-4 mt-1 text-xs text-text-secondary">
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[12px]">visibility</span> {{ number_format($topListing->views_count) }} views</span>
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[12px]">star</span> {{ $topListing->getAverageRating() ?: '—' }}</span>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Recent Inquiries --}}
        <div class="bg-white rounded-2xl border border-border-light overflow-hidden">
            <div class="px-6 py-4 border-b border-border-light flex items-center justify-between">
                <h3 class="text-sm font-bold text-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-purple-500 text-[18px]">mail</span>
                    Recent Inquiries
                </h3>
                <a href="{{ route('owner.inquiries.index') }}" class="text-xs text-primary font-medium hover:underline">View All</a>
            </div>
            <div class="divide-y divide-border-light">
                @forelse($recentInquiries as $inq)
                    <a href="{{ route('owner.inquiries.show', $inq) }}" class="flex items-center justify-between px-6 py-3 hover:bg-background-light/50 transition-colors">
                        <div>
                            <p class="text-sm font-medium text-text-main">{{ $inq->name }}</p>
                            <p class="text-xs text-text-secondary">{{ $inq->listing->title }}</p>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $inq->getStatusBadgeClass() }}">{{ $inq->getStatusLabel() }}</span>
                            <p class="text-[10px] text-text-secondary mt-0.5">{{ $inq->created_at->diffForHumans() }}</p>
                        </div>
                    </a>
                @empty
                    <div class="px-6 py-8 text-center text-sm text-text-secondary">No inquiries yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="bg-white rounded-2xl border border-border-light p-6">
        <h2 class="text-sm font-bold text-text-main mb-3">Quick Actions</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('owner.onboarding.start') }}" class="flex items-center gap-2 bg-primary text-white px-4 py-2.5 rounded-xl text-sm font-medium hover:bg-primary-dark transition-colors">
                <span class="material-symbols-outlined text-[20px]">add_circle</span> Add New Listing
            </a>
            <a href="{{ route('owner.listings.index') }}" class="flex items-center gap-2 bg-background-light text-text-main px-4 py-2.5 rounded-xl text-sm font-medium hover:bg-gray-200 transition-colors">
                <span class="material-symbols-outlined text-[20px]">list</span> View My Listings
            </a>
            <a href="{{ route('owner.support.create') }}" class="flex items-center gap-2 bg-background-light text-text-main px-4 py-2.5 rounded-xl text-sm font-medium hover:bg-gray-200 transition-colors">
                <span class="material-symbols-outlined text-[20px]">support_agent</span> Get Support
            </a>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function() {
    const canvas = document.getElementById('viewsChart');
    if (!canvas) return;
    const labels = @json($chartLabels ?? []);
    const data   = @json($chartData ?? []);
    new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Views',
                data,
                fill: true,
                borderColor: '#1183d4',
                backgroundColor: 'rgba(17, 131, 212, 0.07)',
                borderWidth: 2,
                pointRadius: 2,
                pointHoverRadius: 5,
                tension: 0.4,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
            scales: {
                x: { grid: { display: false }, ticks: { maxRotation: 0, maxTicksLimit: 6, font: { size: 10 } } },
                y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 }, stepSize: 1 } }
            }
        }
    });
})();
</script>
@endpush
