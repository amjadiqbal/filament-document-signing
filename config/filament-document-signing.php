<?php

use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningEvent;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\Policies\SigningRequestPolicy;

return [

    /*
    | Where originals, signature images and signed PDFs are kept. Use a private disk: the
    | plugin streams files through its own signed routes and never links to the disk.
    */
    'disk' => env('DOCUMENT_SIGNING_DISK', 'local'),

    'directory' => 'document-signing',

    /*
    | Disk and folder for PDFs uploaded in the "Send for signature" form before they are sent.
    */
    'upload_disk' => env('DOCUMENT_SIGNING_UPLOAD_DISK', 'local'),

    'upload_max_kb' => 20480,

    /*
    | Public signer routes. The prefix shows in the emailed link; no personal data is ever in
    | the URL (only an opaque id, a random link key and Laravel's URL signature).
    */
    'route_prefix' => 'sign',

    'route_middleware' => ['web'],

    /*
    | Requests per minute per IP for the signer pages, and for sign/decline submissions.
    */
    'rate_limit' => [
        'view' => 60,
        'submit' => 10,
    ],

    /*
    | Defaults for the send form.
    */
    'defaults' => [
        'expires_in_days' => 14,
        'remind_every_days' => 3,
        'order' => 'parallel', // parallel | sequential
    ],

    'max_signers' => 10,

    /*
    | Who the emails come from. Null uses mail.from.
    */
    'mail' => [
        'from_address' => null,
        'from_name' => null,
        'notify_sender_by_email' => true,
        'attach_signed_pdf' => true,
    ],

    /*
    | Database notifications (the Filament bell) to the user who sent the request.
    */
    'database_notifications' => true,

    /*
    | Reminders and expiry run from `php artisan document-signing:tick`. With schedule true the
    | plugin adds it to Laravel's scheduler hourly; run `schedule:run` from cron as usual.
    */
    'schedule' => true,

    /*
    | The signed PDF: a footer line on every original page, and a certificate appended at the
    | end with each signature and the audit trail. Rendered with Record PDF (dompdf).
    */
    'stamp' => [
        'footer' => true,
        'pdf_driver' => 'dompdf',
        'paper' => 'a4',
    ],

    /*
    | Optional: also add the signed PDF to the record's media collection when the record uses
    | spatie/laravel-medialibrary. Null turns it off.
    */
    'media_collection' => null,

    /*
    | The panel colour the signer page uses (any CSS colour). Null uses the default blue.
    */
    'accent_color' => null,

    /*
    | Models and policy, if you extend them.
    */
    'models' => [
        'request' => SigningRequest::class,
        'signer' => Signer::class,
        'event' => SigningEvent::class,
    ],

    'policy' => SigningRequestPolicy::class,
];
