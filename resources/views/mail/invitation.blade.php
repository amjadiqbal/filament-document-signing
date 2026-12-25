<x-mail::message>
# {{ $reminder ? __('filament-document-signing::signing.mail.reminder_heading') : __('filament-document-signing::signing.mail.invite_heading') }}

{{ __('filament-document-signing::signing.mail.hello', ['name' => $signer->name]) }}

{{ $senderName
    ? __('filament-document-signing::signing.mail.invite_from', ['sender' => $senderName, 'title' => $request->title])
    : __('filament-document-signing::signing.mail.invite_plain', ['title' => $request->title]) }}

@if ($request->message)
<x-mail::panel>
{{ $request->message }}
</x-mail::panel>
@endif

<x-mail::button :url="$url">
{{ __('filament-document-signing::signing.mail.review_and_sign') }}
</x-mail::button>

@if ($request->expires_at)
{{ __('filament-document-signing::signing.mail.expires', ['date' => $request->expires_at->toDayDateTimeString()]) }}
@endif

{{ __('filament-document-signing::signing.mail.private_link') }}

{{ __('filament-document-signing::signing.mail.reference', ['reference' => $request->reference()]) }}
</x-mail::message>
