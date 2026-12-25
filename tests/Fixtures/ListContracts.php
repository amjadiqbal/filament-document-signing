<?php

declare(strict_types=1);

namespace AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures;

use Filament\Resources\Pages\ListRecords;

class ListContracts extends ListRecords
{
    protected static string $resource = ContractResource::class;
}
