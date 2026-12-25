<x-mail::message>
# {{ __('filament-document-signing::signing.mail.declined_heading') }}

{{ __('filament-document-signing::signing.mail.declined_body', ['name' => $signer->name, 'email' => $signer->email, 'title' => $request->title]) }}

<x-mail::panel>
{{ $signer->decline_reason }}
</x-mail::panel>

{{ __('filament-document-signing::signing.mail.reference', ['reference' => $request->reference()]) }}
</x-mail::message>
