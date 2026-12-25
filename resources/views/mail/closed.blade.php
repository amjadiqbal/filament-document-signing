<x-mail::message>
# {{ __('filament-document-signing::signing.mail.closed_heading_'.$why) }}

{{ __('filament-document-signing::signing.mail.hello', ['name' => $signer->name]) }}

{{ __('filament-document-signing::signing.mail.closed_body_'.$why, ['title' => $request->title]) }}

{{ __('filament-document-signing::signing.mail.reference', ['reference' => $request->reference()]) }}
</x-mail::message>
