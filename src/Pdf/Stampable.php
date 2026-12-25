<?php

namespace AmjadIqbal\FilamentDocumentSigning\Pdf;

use AmjadIqbal\FilamentDocumentSigning\Exceptions\DocumentNotStampable;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use setasign\Fpdi\PdfParser\PdfParserException;
use setasign\Fpdi\PdfParser\StreamReader;
use Throwable;

/**
 * Opens PDF bytes for page import, rewriting compressed cross-reference files first.
 */
class Stampable
{
    /**
     * Import the document into $pdf and return its page count.
     */
    public static function open(Fpdi $pdf, string $bytes): int
    {
        try {
            return $pdf->setSourceFile(StreamReader::createByString($bytes));
        } catch (CrossReferenceException $e) {
            if ($e->getCode() === CrossReferenceException::ENCRYPTED) {
                throw DocumentNotStampable::encrypted();
            }

            try {
                return $pdf->setSourceFile(StreamReader::createByString(PdfNormalizer::normalize($bytes)));
            } catch (DocumentNotStampable $inner) {
                throw $inner;
            } catch (Throwable $inner) {
                throw DocumentNotStampable::unreadable($inner->getMessage());
            }
        } catch (PdfParserException $e) {
            throw DocumentNotStampable::unreadable($e->getMessage());
        }
    }

    /**
     * Check that the PDF can be signed (page import works) and count its pages.
     */
    public static function pageCount(string $bytes): int
    {
        if (! str_contains(substr($bytes, 0, 1024), '%PDF-')) {
            throw DocumentNotStampable::notAPdf();
        }

        $pdf = new Fpdi;
        $count = static::open($pdf, $bytes);

        try {
            for ($i = 1; $i <= $count; $i++) {
                $pdf->importPage($i);
            }
        } catch (Throwable $e) {
            throw DocumentNotStampable::unreadable($e->getMessage());
        }

        if ($count < 1) {
            throw DocumentNotStampable::unreadable('it has no pages');
        }

        return $count;
    }
}
