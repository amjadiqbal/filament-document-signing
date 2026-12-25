<?php

namespace AmjadIqbal\FilamentDocumentSigning\Mail;

use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SigningInvitationMail extends Mailable
{
    public function __construct(public Signer $signer, public bool $reminder = false) {}

    public function envelope(): Envelope
    {
        $key = $this->reminder ? 'reminder_subject' : 'invite_subject';

        return new Envelope(subject: __('filament-document-signing::signing.mail.'.$key, ['title' => $this->signer->request->title]));
    }

    public function content(): Content
    {
        $request = $this->signer->request;

        return new Content(markdown: 'filament-document-signing::mail.invitation', with: [
            'signer' => $this->signer,
            'request' => $request,
            'url' => $this->signer->signingUrl(),
            'senderName' => $request->sender?->getAttribute('name'),
            'reminder' => $this->reminder,
        ]);
    }
}
