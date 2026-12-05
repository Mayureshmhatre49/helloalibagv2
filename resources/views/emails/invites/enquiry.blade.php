<x-mail::message>
Hello {{ $listing->title }} team,

Someone has sent you an enquiry through [your page on Hello Alibaug]({{ $listingUrl }}). **Just reply to this email to answer {{ $inquiry->name }} directly.**

| | |
|---|---|
| **Name** | {{ $inquiry->name }} |
| **Email** | {{ $inquiry->email }} |
@if($inquiry->phone)
| **Phone** | {{ $inquiry->phone }} |
@endif
@if($inquiry->check_in)
| **From** | {{ $inquiry->check_in->format('j M Y') }} |
@endif
@if($inquiry->check_out)
| **To** | {{ $inquiry->check_out->format('j M Y') }} |
@endif
@if($inquiry->guests)
| **Guests** | {{ $inquiry->guests }} |
@endif

**Message:**

> {{ $inquiry->message }}

We don't take any commission. Enquiries from your page come to you free.

**Claim your listing for free** to manage your page, photos and enquiries yourself:

<x-mail::button :url="$claimUrl" color="success">
Claim your listing
</x-mail::button>

@if($removalUrl)
<small>Don't want to be listed? [Remove your page]({{ $removalUrl }}).</small>
@endif

Warm regards,<br>
The Hello Alibaug team
</x-mail::message>
