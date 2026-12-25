<?php

namespace AmjadIqbal\FilamentDocumentSigning\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum EventType: string implements HasColor, HasIcon, HasLabel
{
    case Created = 'created';
    case Sent = 'sent';
    case Reminded = 'reminded';
    case LinkCopied = 'link_copied';
    case LinkReplaced = 'link_replaced';
    case Viewed = 'viewed';
    case DocumentOpened = 'document_opened';
    case Signed = 'signed';
    case Declined = 'declined';
    case Completed = 'completed';
    case Voided = 'voided';
    case Expired = 'expired';
    case Downloaded = 'downloaded';

    public function getLabel(): string
    {
        return __('filament-document-signing::signing.event.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Signed, self::Completed => 'success',
            self::Declined => 'danger',
            self::Voided, self::Expired => 'gray',
            default => 'info',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Created => 'heroicon-m-document-plus',
            self::Sent, self::Reminded => 'heroicon-m-envelope',
            self::LinkCopied, self::LinkReplaced => 'heroicon-m-link',
            self::Viewed, self::DocumentOpened => 'heroicon-m-eye',
            self::Signed => 'heroicon-m-pencil',
            self::Declined => 'heroicon-m-x-circle',
            self::Completed => 'heroicon-m-check-badge',
            self::Voided => 'heroicon-m-no-symbol',
            self::Expired => 'heroicon-m-clock',
            self::Downloaded => 'heroicon-m-arrow-down-tray',
        };
    }
}
