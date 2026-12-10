<x-mail::message>
Hello {{ $listing->title }} team,

We run **Hello Alibaug** (helloalibaug.com), a curated guide to the best of Alibaug: places to stay, eat and explore, and the local businesses people rely on. We've picked **{{ $listing->title }}** as one of the {{ $wording['kind'] }} we feature:

<x-mail::button :url="$listingUrl">
See your page
</x-mail::button>

The page sends {{ $wording['people'] }} straight to you: your phone number, address and directions{{ $listing->instagramEmbeds() ? ', and some of your own Instagram posts, shown with the official Instagram embed so they stay credited and linked to you' : '' }}. We don't take bookings or commission.

**Claim your listing for free** to manage it yourself:

- {{ $wording['manage'] }}
- keep {{ $wording['details'] }} and other details up to date
- show a **Verified** badge on your page

<x-mail::button :url="$claimUrl" color="success">
Claim your listing
</x-mail::button>

@if ($listing->instagramEmbeds())
If the listing isn't claimed within 10 days, we'll take your Instagram posts off the page and keep just the basic details.

@endif
It takes about two minutes. We'll give you a quick call on the number on the listing to confirm.

We put the details together from public sources, so if anything is wrong just reply to this email and we'll fix it.

**Don't want to be listed?** Reply with "remove" or [use this link]({{ $removalUrl }}) and we'll take the page down. No questions asked.

Warm regards,<br>
The Hello Alibaug team<br>
helloalibaug.com

<small>Reference: {{ $ref }}</small>
</x-mail::message>
