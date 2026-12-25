<?php

declare(strict_types=1);

use AmjadIqbal\FilamentDocumentSigning\Exceptions\DocumentNotStampable;
use AmjadIqbal\FilamentDocumentSigning\Pdf\PdfNormalizer;
use AmjadIqbal\FilamentDocumentSigning\Pdf\Stampable;
use AmjadIqbal\FilamentDocumentSigning\Support\SignatureImage;
use Illuminate\Validation\ValidationException;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use setasign\Fpdi\PdfParser\StreamReader;

it('rewrites an object-stream PDF so the free parser can import every page', function (): void {
    $bytes = file_get_contents(__DIR__.'/../Fixtures/pdf/object-streams.pdf');

    expect(fn () => (new Fpdi)->setSourceFile(StreamReader::createByString($bytes)))->toThrow(CrossReferenceException::class);

    $normalized = PdfNormalizer::normalize($bytes);
    expect($normalized)->toStartWith('%PDF-1.4')->toContain("\nxref\n")
        ->and((new Fpdi)->setSourceFile(StreamReader::createByString($normalized)))->toBe(3)
        ->and(Stampable::pageCount($bytes))->toBe(3);
});

it('counts pages of a dompdf PDF without rewriting it', function (): void {
    expect(Stampable::pageCount($this->pdf()))->toBe(1);
});

it('refuses non-PDF and encrypted input with a readable message', function (): void {
    expect(fn () => Stampable::pageCount('hello'))->toThrow(DocumentNotStampable::class, 'This file is not a PDF.');
    expect(fn () => PdfNormalizer::normalize("%PDF-1.7\n1 0 obj\n<< /Type /XRef /Root 2 0 R /Encrypt 3 0 R /Length 0 >>\nstream\n\nendstream\nendobj\n"))
        ->toThrow(DocumentNotStampable::class);
});

it('accepts a real PNG signature and rejects anything else', function (): void {
    expect(SignatureImage::fromDataUrl($this->signaturePng()))->toStartWith("\x89PNG");

    foreach (['', 'data:image/jpeg;base64,AAAA', 'data:image/png;base64,'.base64_encode('<svg/>'), 'data:image/png;base64,'.base64_encode(str_repeat('a', 500))] as $bad) {
        expect(fn () => SignatureImage::fromDataUrl($bad))->toThrow(ValidationException::class);
    }
});
