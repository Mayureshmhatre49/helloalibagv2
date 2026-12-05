@extends('layouts.admin')
@section('page-title', 'Business Claims')

@section('content')
@php
    $statusColors = ['approved' => 'bg-green-100 text-green-700', 'pending' => 'bg-amber-100 text-amber-700', 'rejected' => 'bg-red-100 text-red-700'];
@endphp

<div class="mb-4 flex flex-wrap gap-2">
    @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
        <a href="{{ route('admin.claims.index', ['status' => $key]) }}"
           class="px-4 py-2 rounded-xl text-sm font-bold border {{ $status === $key ? 'bg-primary text-white border-primary' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
    @endforeach
</div>

@if($errors->any())
    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">{{ $errors->first() }}</div>
@endif

<div class="space-y-4">
    @forelse($claims as $claim)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex flex-col lg:flex-row lg:items-start gap-6">
                <div class="flex-1 min-w-0 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[10px] font-bold px-2 py-1 rounded-lg uppercase tracking-wider {{ $statusColors[$claim->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $claim->status }}</span>
                        <span class="text-xs text-slate-500">Claim #{{ $claim->id }} · {{ $claim->created_at->format('j M Y, g:i A') }}</span>
                        @if(($otherCounts[$claim->listing_id] ?? 0) > 1)
                            <span class="text-[10px] font-bold px-2 py-1 rounded-lg bg-purple-100 text-purple-700">{{ $otherCounts[$claim->listing_id] }} claims on this listing</span>
                        @endif
                    </div>

                    <div>
                        @if($claim->listing)
                            <a href="{{ route('listing.show', [$claim->listing->category->slug, $claim->listing->slug]) }}" target="_blank" class="text-lg font-bold text-primary hover:underline">{{ $claim->listing->title }}</a>
                            <p class="text-xs text-slate-500">Phone on listing: <strong class="text-slate-700">{{ $claim->listing->phone ?: '—' }}</strong></p>
                        @endif
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                        <div><dt class="text-slate-500 text-xs">Claimant</dt><dd class="font-semibold text-slate-900">{{ $claim->claimant_name }} <span class="font-normal text-slate-500">({{ \App\Models\ListingClaim::ROLES[$claim->claimant_role] ?? $claim->claimant_role }})</span></dd></div>
                        <div><dt class="text-slate-500 text-xs">Account</dt><dd class="text-slate-900">{{ $claim->user?->name }} · {{ $claim->user?->email }} @if($claim->user?->email_verified_at)<span class="text-green-600 text-xs">(email verified)</span>@else<span class="text-amber-600 text-xs">(email not verified)</span>@endif</dd></div>
                        <div><dt class="text-slate-500 text-xs">Business phone</dt><dd class="text-slate-900">{{ $claim->business_phone }}</dd></div>
                        <div><dt class="text-slate-500 text-xs">Business email</dt><dd class="text-slate-900 break-all">{{ $claim->business_email }}</dd></div>
                        @if($claim->proof)
                            <div class="sm:col-span-2"><dt class="text-slate-500 text-xs">Proof</dt><dd class="text-slate-900 break-words">{{ $claim->proof }}</dd></div>
                        @endif
                        @if($claim->message)
                            <div class="sm:col-span-2"><dt class="text-slate-500 text-xs">Message</dt><dd class="text-slate-700 whitespace-pre-line">{{ $claim->message }}</dd></div>
                        @endif
                        @if(! $claim->isPending())
                            <div class="sm:col-span-2"><dt class="text-slate-500 text-xs">Reviewed</dt><dd class="text-slate-700">{{ $claim->reviewer?->name ?? '—' }} · {{ $claim->reviewed_at?->format('j M Y') }}@if($claim->admin_note) — {{ $claim->admin_note }}@endif</dd></div>
                        @endif
                    </dl>
                </div>

                @if($claim->isPending())
                    <div class="lg:w-80 space-y-3">
                        <p class="text-xs text-slate-500 bg-amber-50 border border-amber-100 rounded-lg p-3">Before approving, call the <strong>phone on the listing</strong> and confirm this person runs the business.</p>
                        <form action="{{ route('admin.claims.approve', $claim) }}" method="POST" class="space-y-2"
                              onsubmit="return confirm('Hand this listing over to this claimant? They will be able to edit it.')">
                            @csrf
                            <input type="text" name="admin_note" maxlength="500" placeholder="Internal note (optional), e.g. confirmed by phone"
                                   class="w-full rounded-xl border-slate-200 text-sm focus:border-primary focus:ring-primary">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-bold text-sm px-4 py-2.5 rounded-xl">
                                <span class="material-symbols-outlined text-[18px]">check_circle</span> Approve and hand over
                            </button>
                        </form>
                        <form action="{{ route('admin.claims.reject', $claim) }}" method="POST" class="space-y-2">
                            @csrf
                            <input type="text" name="admin_note" required maxlength="500" placeholder="Reason (sent to the claimant)"
                                   class="w-full rounded-xl border-slate-200 text-sm focus:border-primary focus:ring-primary">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 border border-red-200 text-red-600 hover:bg-red-50 font-bold text-sm px-4 py-2.5 rounded-xl">
                                <span class="material-symbols-outlined text-[18px]">cancel</span> Reject
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-16 text-center">
            <span class="material-symbols-outlined text-4xl text-slate-200 mb-2">storefront</span>
            <p class="text-sm text-slate-500">No {{ $status === 'all' ? '' : $status }} claims.</p>
        </div>
    @endforelse
</div>

@if($claims->hasPages())
    <div class="mt-6">{{ $claims->links() }}</div>
@endif
@endsection
