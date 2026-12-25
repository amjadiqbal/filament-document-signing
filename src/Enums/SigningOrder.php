<?php

namespace AmjadIqbal\FilamentDocumentSigning\Enums;

use Filament\Support\Contracts\HasLabel;

enum SigningOrder: string implements HasLabel
{
    case Parallel = 'parallel';
    case Sequential = 'sequential';

    public function getLabel(): string
    {
        return __('filament-document-signing::signing.order.'.$this->value);
    }
}
