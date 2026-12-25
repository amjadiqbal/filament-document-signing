<?php

namespace AmjadIqbal\FilamentDocumentSigning\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum RequestStatus: string implements HasColor, HasIcon, HasLabel
{
    case Sent = 'sent';
    case Completed = 'completed';
    case Declined = 'declined';
    case Voided = 'voided';
    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Sent => __('filament-document-signing::signing.status.request.sent'),
            self::Completed => __('filament-document-signing::signing.status.request.completed'),
            self::Declined => __('filament-document-signing::signing.status.request.declined'),
            self::Voided => __('filament-document-signing::signing.status.request.voided'),
            self::Expired => __('filament-document-signing::signing.status.request.expired'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Sent => 'info',
            self::Completed => 'success',
            self::Declined => 'danger',
            self::Voided, self::Expired => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Sent => 'heroicon-m-paper-airplane',
            self::Completed => 'heroicon-m-check-badge',
            self::Declined => 'heroicon-m-x-circle',
            self::Voided => 'heroicon-m-no-symbol',
            self::Expired => 'heroicon-m-clock',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Sent;
    }
}
