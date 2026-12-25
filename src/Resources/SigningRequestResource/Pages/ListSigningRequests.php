<?php

namespace AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\Pages;

use AmjadIqbal\FilamentDocumentSigning\Actions\SendForSignatureAction;
use AmjadIqbal\FilamentDocumentSigning\Actions\VerifyPdfAction;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListSigningRequests extends ListRecords
{
    protected static string $resource = SigningRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            VerifyPdfAction::make(),
            SendForSignatureAction::make()->label(__('filament-document-signing::signing.admin.send')),
        ];
    }
}
