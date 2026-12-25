<?php

namespace AmjadIqbal\FilamentDocumentSigning\Tables;

use AmjadIqbal\FilamentDocumentSigning\Enums\RequestStatus;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * Badge with the status of the record's latest signing request (needs HasSigningRequests).
 */
class SignatureStatusColumn extends TextColumn
{
    public static function make(?string $name = 'signature_status'): static
    {
        return parent::make($name);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-document-signing::signing.admin.status'));
        $this->badge();
        $this->placeholder(__('filament-document-signing::signing.admin.none'));

        $this->state(function (Model $record): ?RequestStatus {
            /** @var SigningRequest|null $latest */
            $latest = $record->relationLoaded('latestSigningRequest') || method_exists($record, 'latestSigningRequest')
                ? $record->getRelationValue('latestSigningRequest')
                : null;

            return $latest?->status;
        });

        $this->description(function (Model $record): ?string {
            $latest = method_exists($record, 'latestSigningRequest') ? $record->getRelationValue('latestSigningRequest') : null;

            if (! $latest instanceof SigningRequest || $latest->status !== RequestStatus::Sent) {
                return null;
            }

            return $latest->signedCount().' / '.$latest->signers->count();
        });
    }
}
