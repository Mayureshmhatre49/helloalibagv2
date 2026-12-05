<x-mail::message>
Hello {{ $listing->title }} team,

Glad to have you back. As you asked, your page is live on Hello Alibaug again:

<x-mail::button :url="$listingUrl">
See your page
</x-mail::button>

You can still **claim it for free** to manage the details and photos yourself:

<x-mail::button :url="$claimUrl" color="success">
Claim your listing
</x-mail::button>

If you ever want it removed again, just reply "remove".

Thank you,<br>
The Hello Alibaug team
</x-mail::message>
