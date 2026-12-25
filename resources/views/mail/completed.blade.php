<x-mail::message>
# {{ __('filament-document-signing::signing.mail.completed_heading') }}

@if ($name !== '')
{{ __('filament-document-signing::signing.mail.hello', ['name' => $name]) }}
@endif

{{ __('filament-document-signing::signing.mail.completed_body', ['title' => $request->title, 'count' => $request->signers->count()]) }}

@if ($url)
<x-mail::button :url="$url">
{{ __('filament-document-signing::signing.mail.download_signed') }}
</x-mail::button>
@endif

{{ __('filament-document-signing::signing.mail.signed_hash', ['hash' => $request->signed_sha256]) }}

{{ __('filament-document-signing::signing.mail.reference', ['reference' => $request->reference()]) }}
</x-mail::message>
