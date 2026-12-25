<?php

namespace AmjadIqbal\FilamentDocumentSigning\Pdf;

use AmjadIqbal\FilamentDocumentSigning\Exceptions\DocumentChanged;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentRecordPdf\RecordPdf;
use AmjadIqbal\FilamentRecordPdf\Support\PdfRenderOptions;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * Builds the signed PDF in two passes:
 *  1. the original pages, untouched, with a footer line naming the request (the "stamped document");
 *  2. the stamped document plus a certificate, rendered with Record PDF, that shows every signature,
 *     the SHA-256 of the original and of the stamped document, and the audit trail.
 */
class SignedPdfBuilder
{
    /**
     * @return array{bytes: string, stamped_sha256: string, signed_sha256: string, pages: int}
     */
    public function build(SigningRequest $request): array
    {
        $original = Storage::disk($request->disk)->get($request->original_path);

        if ($original === null || hash('sha256', $original) !== $request->original_sha256) {
            throw new DocumentChanged('The stored original does not match the SHA-256 recorded when it was sent.');
        }

        $stamped = $this->stamp($request, $original);
        $stampedHash = hash('sha256', $stamped['bytes']);

        $certificate = RecordPdf::render(
            view('filament-document-signing::pdf.certificate', [
                'request' => $request,
                'stampedSha256' => $stampedHash,
                'pages' => $stamped['pages'],
            ])->render(),
            new PdfRenderOptions(
                driver: (string) config('filament-document-signing.stamp.pdf_driver', 'dompdf'),
                format: (string) config('filament-document-signing.stamp.paper', 'a4'),
                landscape: false,
            ),
        );

        $final = new Fpdi;
        $final->SetAutoPageBreak(false);
        $this->copyPages($final, $stamped['bytes']);
        $this->copyPages($final, $certificate);
        $final->SetTitle($this->latin($request->title));
        $final->SetSubject($this->latin('Signed electronically, reference '.$request->reference()));
        $final->SetCreator('Filament Document Signing');

        $bytes = $final->Output('S');

        return [
            'bytes' => $bytes,
            'stamped_sha256' => $stampedHash,
            'signed_sha256' => hash('sha256', $bytes),
            'pages' => $stamped['pages'],
        ];
    }

    /**
     * @return array{bytes: string, pages: int}
     */
    protected function stamp(SigningRequest $request, string $original): array
    {
        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);
        $pages = Stampable::open($pdf, $original);
        $footer = (bool) config('filament-document-signing.stamp.footer', true);

        for ($i = 1; $i <= $pages; $i++) {
            $template = $pdf->importPage($i);
            $size = $pdf->getTemplateSize($template);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($template);

            if ($footer) {
                $text = $this->latin(__('filament-document-signing::signing.pdf.footer', [
                    'reference' => $request->reference(),
                    'page' => $i,
                    'pages' => $pages,
                ]));
                $pdf->SetFont('Helvetica', '', 6.5);
                $pdf->SetTextColor(90, 98, 112);
                $width = $pdf->GetStringWidth($text);
                $pdf->Text(max(4, ($size['width'] - $width) / 2), $size['height'] - 4, $text);
            }
        }

        return ['bytes' => $pdf->Output('S'), 'pages' => $pages];
    }

    protected function copyPages(Fpdi $pdf, string $bytes): void
    {
        $count = $pdf->setSourceFile(StreamReader::createByString($bytes));

        for ($i = 1; $i <= $count; $i++) {
            $template = $pdf->importPage($i);
            $size = $pdf->getTemplateSize($template);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($template);
        }
    }

    /**
     * FPDF core fonts are Windows-1252. Names in full Unicode are printed on the certificate.
     */
    protected function latin(string $text): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);

        return $converted === false ? preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '' : $converted;
    }
}
