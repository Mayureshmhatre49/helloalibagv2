<x-mail::message>
@if($email->action === 'removed')
# Listing removed at the owner's request

**{{ $email->invite->listing->title }}** was taken down automatically after a reply asking us to remove it. It is hidden (status "rejected"), not deleted: approve it again in the admin panel to restore it.
@else
# A reply needs reading

Someone replied to a claim invite and it wasn't an automatic removal. Read it in the listings@ mailbox and act on it.
@endif

- **From:** {{ $email->from_email }}
- **Subject:** {{ $email->subject }}
@if($email->invite)
- **Listing:** {{ $email->invite->listing->title }} (invite {{ $email->invite->ref }}, sent to {{ $email->invite->email }})
@else
- **Listing:** not matched to an invite
@endif

@if($email->excerpt)
> {{ $email->excerpt }}
@endif

@if($email->invite)
<x-mail::button :url="route('admin.listings.edit', $email->invite->listing->slug)">
Open listing in admin
</x-mail::button>
@endif

Hello Alibaug
</x-mail::message>
