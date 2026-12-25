@php
    $t = fn (string $key, array $replace = []) => __('filament-document-signing::signing.signer.'.$key, $replace);
    $nonce = \Illuminate\Support\Facades\Vite::cspNonce();
    $senderName = $request->sender?->getAttribute('name');
    $done = session('document-signing.done');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#eef1f5">
    <title>{{ $request->title }} · {{ $t('page_title') }}</title>
    @include('filament-document-signing::signer.styles')
</head>
<body>
<a class="skip" href="#sign-panel">{{ $t('skip') }}</a>

<header class="bar">
    <div class="bar__inner">
        <span class="bar__app">{{ config('app.name') }}</span>
        <span class="bar__ref">{{ $t('reference') }} <span class="num" translate="no">{{ $request->reference() }}</span></span>
    </div>
</header>

<main class="layout">
    <section class="desk" aria-label="{{ $t('document_label') }}">
        <div class="desk__head">
            <h1 class="title">{{ $request->title }}</h1>
            <p class="meta">
                {{ trans_choice('filament-document-signing::signing.signer.pages', $request->page_count, ['count' => $request->page_count]) }}
                @if ($senderName)
                    <span aria-hidden="true">·</span> {{ $t('from', ['name' => $senderName]) }}
                @endif
            </p>
        </div>
        <div class="paper">
            <iframe class="paper__frame" src="{{ $documentUrl }}#view=FitH&navpanes=0" title="{{ $t('document_frame', ['title' => $request->title]) }}"></iframe>
        </div>
        <p class="desk__open">
            <a class="link" href="{{ $documentUrl }}" target="_blank" rel="noopener noreferrer">{{ $t('open_document') }}</a>
        </p>
    </section>

    <aside class="rail" id="sign-panel" tabindex="-1">
        @if ($state === 'sign')
            @if ($request->message)
                <div class="note">
                    <p class="note__label">{{ $senderName ? $t('message_from', ['name' => $senderName]) : $t('message') }}</p>
                    <p class="note__body">{{ $request->message }}</p>
                </div>
            @endif

            <form class="form" method="POST" action="{{ $action }}" data-sign-form novalidate>
                @csrf
                <input type="hidden" name="method" value="{{ old('method', 'drawn') }}" data-method>
                <input type="hidden" name="signature" value="" data-signature>

                @if ($errors->any())
                    <div class="alert" role="alert" tabindex="-1" data-error-summary>
                        <p class="alert__title">{{ $t('errors.summary') }}</p>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <fieldset class="group">
                    <legend class="group__title">{{ $t('identity_title') }}</legend>

                    <div class="field">
                        <label for="ds-name">{{ $t('full_name') }}</label>
                        <input id="ds-name" name="signed_name" type="text" autocomplete="name" spellcheck="false" required maxlength="120"
                               value="{{ old('signed_name', $signer->name) }}" data-name
                               @error('signed_name') aria-invalid="true" aria-describedby="ds-name-error" @enderror>
                        @error('signed_name')<p class="field__error" id="ds-name-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="ds-email">{{ $t('email') }}</label>
                        <input id="ds-email" name="email" type="email" autocomplete="email" inputmode="email" spellcheck="false" autocapitalize="off" required maxlength="254"
                               value="{{ old('email') }}" aria-describedby="ds-email-hint @error('email') ds-email-error @enderror"
                               @error('email') aria-invalid="true" @enderror>
                        <p class="field__hint" id="ds-email-hint">{{ $t('email_hint') }}</p>
                        @error('email')<p class="field__error" id="ds-email-error">{{ $message }}</p>@enderror
                    </div>
                </fieldset>

                <fieldset class="group" data-pad-group>
                    <legend class="group__title">{{ $t('signature_title') }}</legend>

                    <div class="tabs" role="tablist" aria-label="{{ $t('signature_method') }}">
                        <button type="button" role="tab" id="ds-tab-draw" aria-controls="ds-panel-draw" aria-selected="true" data-tab="drawn">{{ $t('draw') }}</button>
                        <button type="button" role="tab" id="ds-tab-type" aria-controls="ds-panel-type" aria-selected="false" tabindex="-1" data-tab="typed">{{ $t('type') }}</button>
                    </div>

                    <div class="pad" id="ds-panel-draw" role="tabpanel" aria-labelledby="ds-tab-draw" data-panel="drawn">
                        <div class="pad__surface">
                            <canvas class="pad__canvas" data-canvas aria-label="{{ $t('draw_area') }}" role="img"></canvas>
                            <span class="pad__line" aria-hidden="true"><span class="pad__x">×</span></span>
                            <span class="pad__hint" data-pad-hint aria-hidden="true">{{ $t('draw_hint') }}</span>
                        </div>
                        <div class="pad__tools">
                            <button type="button" class="ghost" data-undo disabled>{{ $t('undo') }}</button>
                            <button type="button" class="ghost" data-clear disabled>{{ $t('clear') }}</button>
                        </div>
                    </div>

                    <div class="pad" id="ds-panel-type" role="tabpanel" aria-labelledby="ds-tab-type" data-panel="typed" hidden>
                        <div class="field">
                            <label for="ds-typed">{{ $t('typed_label') }}</label>
                            <input id="ds-typed" type="text" maxlength="60" autocomplete="off" spellcheck="false" value="{{ old('signed_name', $signer->name) }}" data-typed>
                        </div>
                        <div class="pad__surface pad__surface--preview" aria-hidden="true">
                            <span class="pad__typed" data-typed-preview></span>
                            <span class="pad__line"><span class="pad__x">×</span></span>
                        </div>
                    </div>
                    @error('signature')<p class="field__error" id="ds-signature-error">{{ $message }}</p>@enderror
                    <p class="field__error" data-pad-error role="alert" hidden>{{ $t('errors.signature') }}</p>
                </fieldset>

                <div class="consent">
                    <input id="ds-consent" type="checkbox" name="consent" value="1" required @checked(old('consent'))
                           @error('consent') aria-invalid="true" aria-describedby="ds-consent-error" @enderror>
                    <label for="ds-consent">{{ $t('consent') }}</label>
                </div>
                @error('consent')<p class="field__error" id="ds-consent-error">{{ $message }}</p>@enderror

                <button type="submit" class="primary" data-submit>
                    <span data-submit-label data-busy-label="{{ $t('signing') }}">{{ $t('sign_button') }}</span>
                </button>

                <p class="fineprint">{{ $t('recorded') }}</p>
            </form>

            <details class="decline" @if ($errors->has('reason')) open @endif>
                <summary>{{ $t('decline_toggle') }}</summary>
                <form method="POST" action="{{ $declineAction }}" class="decline__form">
                    @csrf
                    <div class="field">
                        <label for="ds-reason">{{ $t('decline_reason') }}</label>
                        <textarea id="ds-reason" name="reason" rows="3" required minlength="3" maxlength="1000"
                                  @error('reason') aria-invalid="true" aria-describedby="ds-reason-error" @enderror>{{ old('reason') }}</textarea>
                        @error('reason')<p class="field__error" id="ds-reason-error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="danger">{{ $t('decline_button') }}</button>
                </form>
            </details>

            <noscript><p class="alert">{{ $t('noscript') }}</p></noscript>
        @else
            <div class="state state--{{ $state }}" role="status">
                <h2 class="state__title">{{ $t('state.'.$state.'.title') }}</h2>
                <p class="state__body">{{ trans_choice('filament-document-signing::signing.signer.state.'.$state.'.body', $request->signers->count(), ['name' => $signer->name, 'count' => $request->signers->count(), 'signed' => $request->signedCount()]) }}</p>
                @if ($signedUrl)
                    <a class="primary" href="{{ $signedUrl }}">{{ $t('download_signed') }}</a>
                @endif
            </div>

            <ol class="people" aria-label="{{ $t('signers') }}">
                @foreach ($request->signers as $person)
                    <li class="people__row">
                        <span class="people__name">{{ $person->is($signer) ? $t('you') : $person->name }}</span>
                        <span class="chip chip--{{ $person->status->value }}">{{ $person->status->getLabel() }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <p class="about">{{ $t('about') }}</p>
    </aside>
</main>

@if ($state === 'sign')
    @include('filament-document-signing::signer.script')
@endif
</body>
</html>
