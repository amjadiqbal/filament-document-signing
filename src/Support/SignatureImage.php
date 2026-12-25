<?php

namespace AmjadIqbal\FilamentDocumentSigning\Support;

use Illuminate\Validation\ValidationException;

/**
 * Validates the PNG the signer page sends (a drawn or a typed signature, both drawn to a canvas).
 */
class SignatureImage
{
    public const MAX_BYTES = 400_000;

    public static function fromDataUrl(string $dataUrl): string
    {
        if (! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', trim($dataUrl), $m)) {
            static::fail();
        }

        $png = base64_decode($m[1], true);

        if ($png === false || strlen($png) < 100 || strlen($png) > static::MAX_BYTES || ! str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
            static::fail();
        }

        $info = @getimagesizefromstring($png);

        if ($info === false || $info[2] !== IMAGETYPE_PNG || $info[0] < 40 || $info[1] < 20 || $info[0] > 2400 || $info[1] > 1200) {
            static::fail();
        }

        return $png;
    }

    /**
     * @return never
     */
    protected static function fail(): void
    {
        throw ValidationException::withMessages(['signature' => __('filament-document-signing::signing.signer.errors.signature')]);
    }
}
