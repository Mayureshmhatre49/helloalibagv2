<x-mail::message>
@php $listing = $invite?->listing; @endphp
@if($action === 'removed')
# Listing removed at the owner's request

**{{ $listing->title }}** was taken down automatically {{ $email ? 'after a reply asking us to remove it' : 'when the business used the removal link in our invite' }}. It is hidden (status "rejected"), not deleted. If they ask for it back, a reply saying so restores it, or approve it again in the admin panel.
@elseif($action === 'restored')
# Listing put back at the owner's request

**{{ $listing->title }}** had been removed by the business, and they {{ $email ? 'replied asking for it back' : 'used the "Put my page back" link' }}, so it is live again.
@else
# A reply needs reading

Someone replied to a claim invite and it wasn't an automatic removal or restore. Read it in the listings@ mailbox and act on it.
@endif

@if($email)
- **From:** {{ $email->from_email }}
- **Subject:** {{ $email->subject }}
@endif
@if($invite)
- **Listing:** {{ $listing->title }} (invite {{ $invite->ref }}, sent to {{ $invite->email }})
@else
- **Listing:** not matched to an invite
@endif

@if($email?->excerpt)
> {{ $email->excerpt }}
@endif

@if($listing)
<x-mail::button :url="route('admin.listings.edit', $listing->slug)">
Open listing in admin
</x-mail::button>
@endif

Hello Alibaug
</x-mail::message>
