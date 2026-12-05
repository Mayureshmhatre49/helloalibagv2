<x-mail::message>
Hello {{ $listing->title }} team,

As you asked, we've taken your page down from Hello Alibaug. It no longer appears on the site or in our search.

**Changed your mind?** You can put your page back yourself at any time:

<x-mail::button :url="$relistUrl" color="success">
Put my page back
</x-mail::button>

Or just reply to this email with "add it back" and we'll relist it.

Thank you,<br>
The Hello Alibaug team
</x-mail::message>
