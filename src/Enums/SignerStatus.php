<?php

namespace AmjadIqbal\FilamentDocumentSigning\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SignerStatus: string implements HasColor, HasLabel
{
    /** Waiting for an earlier signer (in-order requests). */
    case Waiting = 'waiting';
    case Sent = 'sent';
    case Viewed = 'viewed';
    case Signed = 'signed';
    case Declined = 'declined';

    public function getLabel(): string
    {
        return __('filament-document-signing::signing.status.signer.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Waiting => 'gray',
            self::Sent, self::Viewed => 'info',
            self::Signed => 'success',
            self::Declined => 'danger',
        };
    }

    public function isPending(): bool
    {
        return in_array($this, [self::Waiting, self::Sent, self::Viewed], true);
    }
}
