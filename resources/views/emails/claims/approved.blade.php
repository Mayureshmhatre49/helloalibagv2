<x-mail::message>
# Your business is now yours to manage

Hi **{{ $claim->claimant_name }}**,

We've verified your claim. You now manage this listing on Hello Alibaug, and it carries the **Verified** badge:

<x-mail::panel>
**{{ $claim->listing->title }}**<br>
{{ $claim->listing->category?->name }} · {{ $claim->listing->area?->name ?? 'Alibaug' }}
</x-mail::panel>

**Three things to do first:**

1. **Add your best photos.** Six to eight good photos are the biggest single difference to how many guests contact you.
2. **Check your details:** phone, timings, prices and description.
3. **Reply to enquiries quickly.** They now come straight to you.

Changes you save are checked by our team before they go live, usually within a day. Your Verified badge stays.

<x-mail::button :url="route('owner.dashboard')">
Open your dashboard
</x-mail::button>

<x-mail::button :url="route('listing.show', [$claim->listing->category->slug, $claim->listing->slug])" color="success">
View your listing
</x-mail::button>

Warm regards,<br>
**The Hello Alibaug Team**
</x-mail::message>
