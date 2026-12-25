@php
    $t = fn (string $key, array $replace = []) => __('filament-document-signing::signing.certificate.'.$key, $replace);
    $when = fn ($date) => $date ? $date->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s T (P)') : '—';
    $disk = \Illuminate\Support\Facades\Storage::disk($request->disk);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 18mm 16mm 18mm 16mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #0f172a; line-height: 1.45; }
    h1 { font-size: 16pt; margin: 0 0 2mm; }
    h2 { font-size: 11pt; margin: 7mm 0 2.5mm; padding-bottom: 1.5mm; border-bottom: 0.4mm solid #0f172a; }
    .muted { color: #4a5568; }
    table { width: 100%; border-collapse: collapse; }
    td, th { text-align: left; vertical-align: top; padding: 1.4mm 2mm 1.4mm 0; }
    .facts td:first-child { width: 42mm; color: #4a5568; }
    .hash { font-family: "DejaVu Sans Mono", monospace; font-size: 7.5pt; word-break: break-all; }
    .signer { border: 0.3mm solid #c9d1dc; padding: 3mm; margin-bottom: 3mm; page-break-inside: avoid; }
    .signer td { padding: 0.8mm 2mm 0.8mm 0; }
    .sig { height: 20mm; border-bottom: 0.3mm solid #64748b; margin-bottom: 1.5mm; }
    .sig img { height: 20mm; }
    .events th { font-size: 7.5pt; color: #4a5568; border-bottom: 0.3mm solid #c9d1dc; }
    .events td { font-size: 7.5pt; border-bottom: 0.2mm solid #e2e8f0; }
    .note { margin-top: 6mm; font-size: 7.5pt; color: #4a5568; }
</style>
</head>
<body>
    <h1>{{ $t('title') }}</h1>
    <p class="muted">{{ $t('subtitle') }}</p>

    <table class="facts">
        <tr><td>{{ $t('document') }}</td><td>{{ $request->title }}</td></tr>
        @if ($request->original_name)
            <tr><td>{{ $t('file') }}</td><td>{{ $request->original_name }}</td></tr>
        @endif
        <tr><td>{{ $t('reference') }}</td><td>{{ $request->reference() }} <span class="muted">({{ $request->ulid }})</span></td></tr>
        <tr><td>{{ $t('pages') }}</td><td>{{ $t('pages_value', ['count' => $pages]) }}</td></tr>
        <tr><td>{{ $t('sent_at') }}</td><td>{{ $when($request->created_at) }}@if ($request->sender?->getAttribute('name')) · {{ $t('by', ['name' => $request->sender->getAttribute('name')]) }}@endif</td></tr>
        <tr><td>{{ $t('order') }}</td><td>{{ $request->order->getLabel() }}</td></tr>
        <tr><td>{{ $t('completed_at') }}</td><td>{{ $when($request->signers->max('signed_at')) }}</td></tr>
        <tr><td>{{ $t('original_hash') }}</td><td class="hash">{{ $request->original_sha256 }}</td></tr>
        <tr><td>{{ $t('stamped_hash') }}</td><td class="hash">{{ $stampedSha256 }}</td></tr>
    </table>

    <h2>{{ $t('signatures') }}</h2>
    @foreach ($request->signers as $signer)
        @php $png = $signer->signature_path ? $disk->get($signer->signature_path) : null; @endphp
        <div class="signer">
            <div class="sig">
                @if ($png)
                    <img src="data:image/png;base64,{{ base64_encode($png) }}" alt="">
                @endif
            </div>
            <table>
                <tr><td style="width:42mm" class="muted">{{ $t('signed_name') }}</td><td><strong>{{ $signer->signed_name }}</strong> ({{ $t('invited_as', ['name' => $signer->name]) }})</td></tr>
                <tr><td class="muted">{{ $t('email') }}</td><td>{{ $signer->email }} · {{ $t('email_confirmed') }}</td></tr>
                <tr><td class="muted">{{ $t('method') }}</td><td>{{ $t('method_'.$signer->signature_method) }}</td></tr>
                <tr><td class="muted">{{ $t('signed_at') }}</td><td>{{ $when($signer->signed_at) }}</td></tr>
                <tr><td class="muted">{{ $t('consent') }}</td><td>{{ $when($signer->consented_at) }}</td></tr>
                <tr><td class="muted">{{ $t('ip') }}</td><td>{{ $signer->ip_address ?? '—' }}</td></tr>
                <tr><td class="muted">{{ $t('user_agent') }}</td><td>{{ $signer->user_agent ?? '—' }}</td></tr>
                <tr><td class="muted">{{ $t('signature_hash') }}</td><td class="hash">{{ $signer->signature_sha256 }}</td></tr>
            </table>
        </div>
    @endforeach

    <h2>{{ $t('audit') }}</h2>
    <table class="events">
        <thead><tr><th style="width:38mm">{{ $t('time') }}</th><th style="width:30mm">{{ $t('event') }}</th><th>{{ $t('who') }}</th><th style="width:26mm">{{ $t('ip') }}</th></tr></thead>
        <tbody>
        @foreach ($request->events as $event)
            <tr>
                <td>{{ $when($event->created_at) }}</td>
                <td>{{ $event->type->getLabel() }}</td>
                <td>{{ $event->signer ? $event->signer->name.' <'.$event->signer->email.'>' : ($event->actor?->getAttribute('name') ?? $t('system')) }}</td>
                <td>{{ $event->ip_address ?? '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <p class="note">{{ $t('legal') }}</p>
</body>
</html>
