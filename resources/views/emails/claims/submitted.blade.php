<x-mail::message>
# New business claim

**{{ $claim->claimant_name }}** says they are the {{ strtolower(\App\Models\ListingClaim::ROLES[$claim->claimant_role] ?? $claim->claimant_role) }} of this listing:

<x-mail::panel>
**{{ $claim->listing->title }}**<br>
{{ $claim->listing->category?->name }} · {{ $claim->listing->area?->name ?? 'Alibaug' }}
</x-mail::panel>

- **Account:** {{ $claim->user->name }} ({{ $claim->user->email }})
- **Business phone:** {{ $claim->business_phone }}
- **Business email:** {{ $claim->business_email }}
@if($claim->proof)
- **Proof:** {{ $claim->proof }}
@endif
@if($claim->message)

> {{ $claim->message }}
@endif

Before approving, call the business on the number **on the listing** (not only the number above) and confirm this person runs it.

<x-mail::button :url="route('admin.claims.index', ['status' => 'pending'])">
Review claim
</x-mail::button>

Hello Alibaug
</x-mail::message>
