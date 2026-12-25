<?php

declare(strict_types=1);

namespace AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures;

use AmjadIqbal\FilamentDocumentSigning\Actions\SendForSignatureAction;
use AmjadIqbal\FilamentDocumentSigning\RelationManagers\SigningRequestsRelationManager;
use AmjadIqbal\FilamentDocumentSigning\Tables\SignatureStatusColumn;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContractResource extends Resource
{
    protected static ?string $model = Contract::class;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('latestSigningRequest.signers'))
            ->columns([
                TextColumn::make('number'),
                TextColumn::make('client'),
                SignatureStatusColumn::make(),
            ])
            ->recordActions([
                SendForSignatureAction::make()
                    ->pdfView('contract-pdf')
                    ->defaultSigners(fn (Contract $record) => [['name' => $record->client, 'email' => $record->client_email]])
                    ->defaultTitle(fn (Contract $record) => 'Contract '.$record->number),
            ]);
    }

    public static function getRelations(): array
    {
        return [SigningRequestsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContracts::route('/'),
            'view' => ViewContract::route('/{record}'),
        ];
    }
}
