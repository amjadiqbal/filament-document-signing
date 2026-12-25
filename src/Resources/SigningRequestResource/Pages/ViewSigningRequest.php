<?php

namespace AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\Pages;

use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource;
use Filament\Resources\Pages\ViewRecord;

class ViewSigningRequest extends ViewRecord
{
    protected static string $resource = SigningRequestResource::class;

    protected function getHeaderActions(): array
    {
        return SigningRequestResource::requestActions();
    }
}
