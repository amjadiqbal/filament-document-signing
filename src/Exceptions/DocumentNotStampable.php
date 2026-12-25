<?php

namespace AmjadIqbal\FilamentDocumentSigning\Exceptions;

use RuntimeException;

/**
 * The PDF can't be stamped by the free parser. The message is safe to show to the sender.
 */
class DocumentNotStampable extends RuntimeException
{
    public static function notAPdf(): self
    {
        return new self(__('filament-document-signing::signing.errors.not_pdf'));
    }

    public static function encrypted(): self
    {
        return new self(__('filament-document-signing::signing.errors.encrypted'));
    }

    public static function unreadable(string $why): self
    {
        return new self(__('filament-document-signing::signing.errors.unreadable', ['why' => $why]));
    }
}
