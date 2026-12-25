<?php

namespace AmjadIqbal\FilamentDocumentSigning\Mail;

use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SigningCompletedMail extends Mailable
{
    public function __construct(public SigningRequest $request, public string $recipientName, public ?Signer $signer = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('filament-document-signing::signing.mail.completed_subject', ['title' => $this->request->title]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'filament-document-signing::mail.completed', with: [
            'request' => $this->request,
            'name' => $this->recipientName,
            'url' => $this->signer?->signedDocumentUrl(),
        ]);
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! config('filament-document-signing.mail.attach_signed_pdf', true) || ! $this->request->signed_path) {
            return [];
        }

        $request = $this->request;

        return [
            Attachment::fromData(fn () => (string) Storage::disk($request->disk)->get((string) $request->signed_path), Str::slug($request->title ?: 'document').'-signed.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
