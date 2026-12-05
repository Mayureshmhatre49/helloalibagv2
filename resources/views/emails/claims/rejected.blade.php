<x-mail::message>
# About your business claim

Hi **{{ $claim->claimant_name }}**,

Thank you for claiming **{{ $claim->listing->title }}** on Hello Alibaug. We weren't able to verify the claim this time.

@if($claim->admin_note)
<x-mail::panel>
{{ $claim->admin_note }}
</x-mail::panel>
@endif

If you do run this business, just reply to this email with something that shows it, such as a GST or FSSAI certificate, a business card, or a message from the business's official Instagram account, and we'll take another look.

Warm regards,<br>
**The Hello Alibaug Team**
</x-mail::message>
