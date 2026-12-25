<?php

namespace AmjadIqbal\FilamentDocumentSigning\Mail;

use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * To signers already emailed: the request was declined by someone else, voided or expired.
 */
class SigningClosedMail extends Mailable
{
    /**
     * @param  'declined'|'voided'|'expired'  $why
     */
    public function __construct(public SigningRequest $request, public Signer $signer, public string $why) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('filament-document-signing::signing.mail.closed_subject_'.$this->why, ['title' => $this->request->title]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'filament-document-signing::mail.closed', with: [
            'request' => $this->request,
            'signer' => $this->signer,
            'why' => $this->why,
        ]);
    }
}
