<p align="center"><img alt="Document Signing for Filament: a contract with a yellow 'Sign here' tab and its signature certificate" src="https://raw.githubusercontent.com/amjadiqbal/filament-document-signing/main/art/hero.png" width="100%"></p>

# Document Signing for Filament

Send a PDF for signature from inside your Filament 4 or 5 panel. Signers open a private link, read the
document, draw or type their signature and agree to sign. When everyone has signed, the record gets back a
PDF with a footer line on every page and a signature certificate with the audit trail.

It runs in your own app: no DocuSign, ZapSign or other account, and no fee per envelope. It builds on
[Record PDF](https://github.com/amjadiqbal/filament-record-pdf), so any record you can render as a PDF can be
sent for signature, and you can also upload any PDF.

[![Latest Version](https://img.shields.io/packagist/v/amjadiqbal/filament-document-signing.svg?style=flat-square)](https://packagist.org/packages/amjadiqbal/filament-document-signing)
[![PHP Version](https://img.shields.io/packagist/php-v/amjadiqbal/filament-document-signing?style=flat-square)](https://packagist.org/packages/amjadiqbal/filament-document-signing)
[![License](https://img.shields.io/packagist/l/amjadiqbal/filament-document-signing.svg?style=flat-square)](LICENSE.md)

> **Simple electronic signatures only.** Read [What a signature from this plugin proves](#what-a-signature-from-this-plugin-proves)
> before you rely on it for a document.

## What you get

- **Send for signature** action: this record as a PDF (a Blade view, rendered by Record PDF) or an uploaded PDF,
  to 1–10 signers, **all at once or in order**, with a message, an expiry and automatic reminders.
- **Private signer page**, no login: the PDF, name and email confirmation, **draw or type** a signature,
  a consent checkbox, and **decline with a reason**. Works on phones and with the keyboard.
- **Signed PDF**: the original pages, unchanged, with a footer line (reference, page x of y), followed by a
  **signature certificate**: each signature, signer name and email, method, time, IP address, browser, and the
  SHA-256 of the original file and of the signed pages, then the full audit trail.
- **Signing requests** resource: status, progress, signers, a timeline of every event, **remind**, **void**,
  **copy a signer's link**, **replace a link**, download the original or the signed PDF, and **verify a PDF**
  against the stored fingerprints.
- **Status column** and **relation manager** for your own resources.
- Emails for signers (invitation, reminder, signed copy, cancelled/declined/expired) and for the sender, plus
  Filament database notifications.
- Laravel events for every step, policies for every action.

## Requirements

- PHP 8.3+, Laravel 12 or 13, Filament 4 or 5. (PHP 8.2 is not supported: since 2026-12-23 the only openspout
  release without a known vulnerability, which Filament depends on, needs PHP 8.3.)
- `ext-gd` (recommended: dompdf uses it to place the signature images on the certificate) and `ext-zlib`
- A working mailer (for local testing, the `log` mailer or Mailpit)

## Installation

```bash
composer require amjadiqbal/filament-document-signing
php artisan vendor:publish --tag="filament-document-signing-migrations"
php artisan migrate
```

Register the plugin in your panel provider:

```php
use AmjadIqbal\FilamentDocumentSigning\DocumentSigningPlugin;

$panel->plugin(
    DocumentSigningPlugin::make()
        ->navigationGroup('Documents'), // optional
);
```

That adds the **Signing requests** page, where you can send any uploaded PDF straight away.

Optionally publish the config: `php artisan vendor:publish --tag="filament-document-signing-config"`.

## Sending from a record

Add the trait to the model, and the action to its resource:

```php
use AmjadIqbal\FilamentDocumentSigning\Concerns\HasSigningRequests;

class Contract extends Model
{
    use HasSigningRequests;
}
```

```php
use AmjadIqbal\FilamentDocumentSigning\Actions\SendForSignatureAction;
use AmjadIqbal\FilamentDocumentSigning\Tables\SignatureStatusColumn;

public static function table(Table $table): Table
{
    return $table
        ->modifyQueryUsing(fn ($query) => $query->with('latestSigningRequest.signers'))
        ->columns([
            // ...
            SignatureStatusColumn::make(),
        ])
        ->recordActions([
            SendForSignatureAction::make()
                ->pdfView('pdf.contract')                       // a Blade view that receives $record
                ->defaultTitle(fn (Contract $record) => "Contract {$record->number}")
                ->defaultSigners(fn (Contract $record) => [
                    ['name' => $record->client_name, 'email' => $record->client_email],
                ]),
        ]);
}
```

The action accepts every Record PDF option (`pdfView()`, `pdfData()`, `pdfFormat()`, `pdfLandscape()`,
`pdfDriver()`, `modifyPdfUsing()`), so the PDF is exactly the one your Record PDF actions produce. Use
`->allowUpload(false)` to send only the record, or `->allowRecordPdf(false)` to always ask for an upload.

Show the requests on the record's page with the relation manager:

```php
use AmjadIqbal\FilamentDocumentSigning\RelationManagers\SigningRequestsRelationManager;

public static function getRelations(): array
{
    return [SigningRequestsRelationManager::class];
}
```

### Sending from code

```php
use AmjadIqbal\FilamentDocumentSigning\Enums\SigningOrder;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;

$request = app(SigningManager::class)->send(
    pdf: $pdfBytes,
    title: 'Service agreement',
    signers: [
        ['name' => 'Jane Example', 'email' => 'jane@example.com'],
        ['name' => 'John Example', 'email' => 'john@example.com'],
    ],
    order: SigningOrder::Sequential,
    expiresInDays: 14,
    remindEveryDays: 3,
    signable: $contract,
    sender: auth()->user(),
);
```

## The signed PDF

When the last signer signs, `FinalizeSigningRequest` builds the signed PDF (on your queue, or straight away
with the `sync` driver):

1. Every original page, unchanged, with a small footer line: *Signed electronically · Reference ABCD-EFGH-IJKL ·
   Page 1 of 3* (turn it off with `stamp.footer`).
2. A signature certificate, rendered with Record PDF (dompdf): each signature image, the name the signer typed,
   the email they confirmed, drawn or typed, signed and consent times, IP address and browser, the SHA-256 of the
   signature image, of the original file and of the signed pages, and the audit trail.

The file is stored on your disk, emailed to every signer and the sender, shown on the request page, and, if you
set `media_collection` and the record uses spatie/laravel-medialibrary, added to the record's media.

Signatures are placed on the certificate page, not on the document's own signature lines. Placing them on fields
inside the document is planned for a later Pro version.

## What a signature from this plugin proves

This plugin collects **simple electronic signatures**. For each signer it records that:

- someone opened a private link that was sent only to the signer's email address;
- they typed that same email address, and the name they sign with;
- they ticked a box agreeing to sign electronically, and drew or typed a signature;
- from which IP address and browser, and when (each step is an audit event).

The SHA-256 fingerprints show later whether a file was changed: the original is checked again before signing
is finalised, and **Verify a PDF** compares any file with the signed copies.

It does **not**:

- check identity documents, or prove who was at the keyboard if someone else had access to the inbox;
- create an advanced or qualified electronic signature (eIDAS) or a certificate-based digital signature
  embedded in the PDF;
- give legal advice. Whether a simple electronic signature is enough depends on the document and the law that
  applies to it. Some documents (for example certain property, family or notarised documents in many
  countries) need more.

## Security

- Signer links are Laravel **signed URLs** that expire with the request, plus a random per-signer key you can
  replace (the old link then returns 404). They contain no names or email addresses.
- Signer routes run in the `web` middleware group (sessions, **CSRF**), are **rate limited**
  (`rate_limit.view`, `rate_limit.submit`), and send `no-store`, `noindex` and `no-referrer` headers.
- Files live on a private disk (`disk`, default `local`) and are only streamed through signed routes or panel
  actions. Signature images are validated as real PNGs with size limits.
- Audit events are append-only (the model refuses updates).
- If your app runs behind a proxy, configure Laravel's trusted proxies so IP addresses are recorded correctly.

## Reminders and expiry

The plugin adds `document-signing:tick` to Laravel's scheduler (hourly). Make sure `php artisan schedule:run` runs
from cron. It expires overdue requests and emails reminders every *n* days to signers who haven't signed. An
overdue link is also closed the first time someone opens it. Turn the schedule off with `schedule => false` and
run the command yourself if you prefer.

## Authorization

- **Sending from a record** checks the record's policy: `sendForSignature()` if it exists, otherwise `update()`
  (the first one the policy defines decides). With no policy, panel access is the gate.
- **Managing requests** uses `SigningRequestPolicy`: `viewAny`, `view`, `create`, `void`, `remind`, `download`,
  `copyLink`, `replaceLink`. The default allows any signed-in panel user. Point `policy` in the config at your own
  class, or register one with `Gate::policy()`, to narrow it (for example to the sender).

## Events

`SigningRequestSent`, `SignerSigned`, `SignerDeclined`, `SigningRequestCompleted`, `SigningRequestVoided`, in
`AmjadIqbal\FilamentDocumentSigning\Events`.

## Configuration

| Key | Default | What it does |
|---|---|---|
| `disk`, `directory` | `local`, `document-signing` | Where originals, signatures and signed PDFs are stored |
| `upload_max_kb` | `20480` | Largest PDF the send form accepts |
| `route_prefix`, `route_middleware` | `sign`, `['web']` | The public signer URLs |
| `rate_limit.view`, `rate_limit.submit` | `60`, `10` | Requests per minute per IP |
| `defaults.*` | 14 days, remind every 3, all at once | Send form defaults |
| `max_signers` | `10` | Signers per request |
| `mail.*` | | From address, sender emails, attach the signed PDF |
| `database_notifications` | `true` | Filament bell notifications to the sender |
| `schedule` | `true` | Register `document-signing:tick` hourly |
| `stamp.footer`, `stamp.pdf_driver`, `stamp.paper` | `true`, `dompdf`, `a4` | The signed PDF |
| `media_collection` | `null` | Also add the signed PDF to the record's media library |
| `accent_color` | `null` (blue) | Button colour on the signer page |

Translations: publish with `--tag="filament-document-signing-translations"`. Views (signer page, emails,
certificate): `--tag="filament-document-signing-views"`.

## PDFs it can sign

Any unencrypted PDF. Files from Word, Google Docs, pdf-lib and most modern tools use compressed cross-reference
streams; the plugin rewrites those into a classic layout before stamping, copying page content byte for byte.
Password-protected PDFs are refused with a clear message.

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Support

- 🐛 **Bug or feature request**: [open an issue](https://github.com/amjadiqbal/filament-document-signing/issues)
- 🔒 **Security issue**: please report it privately through GitHub's security tab

## Need this customised, or something built?

I'm available for custom development, package integration, and technical consulting.

[![Hire me on Upwork](https://img.shields.io/badge/Hire%20me-Upwork-6FDA44?style=flat-square&logo=upwork&logoColor=white)](https://www.upwork.com/freelancers/amjadkhatri)

## More packages

This is part of a family of open-source packages. See [all of them](https://github.com/amjadiqbal?tab=repositories).

| | |
|---|---|
| [filament-record-pdf](https://github.com/amjadiqbal/filament-record-pdf) | Preview, download, email and save any Filament record as a PDF |
| [filament-change-requests](https://github.com/amjadiqbal/filament-change-requests) | Hold record edits in Filament for approval, with a field-by-field diff |
| [filament-deleted-records](https://github.com/amjadiqbal/filament-deleted-records) | A recycle bin for spatie/laravel-deleted-models in Filament |

## Credits

- [Amjad Iqbal](https://github.com/amjadiqbal)
- PDF page import: [FPDI](https://github.com/Setasign/FPDI) (MIT) and [FPDF](http://www.fpdf.org) by Setasign/Olivier Plathey
- Typed signature font: [Herr Von Muellerhoff](https://fonts.google.com/specimen/Herr+Von+Muellerhoff) by Alejandro Paul,
  SIL Open Font License 1.1 (`resources/fonts/OFL.txt`)

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
