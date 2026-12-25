<?php

namespace AmjadIqbal\FilamentDocumentSigning\Mail;

use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To the sender: a signer declined.
 */
class SigningDeclinedMail extends Mailable
{
    public function __construct(public SigningRequest $request, public Signer $signer) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('filament-document-signing::signing.mail.declined_subject', ['name' => $this->signer->name, 'title' => $this->request->title]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'filament-document-signing::mail.declined', with: [
            'request' => $this->request,
            'signer' => $this->signer,
        ]);
    }
}
