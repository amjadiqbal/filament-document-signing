<?php

namespace AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\RelationManagers;

use AmjadIqbal\FilamentDocumentSigning\Models\SigningEvent;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The append-only timeline of a request.
 */
class EventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('filament-document-signing::signing.admin.events');
    }

    public function table(Table $table): Table
    {
        $t = fn (string $key) => __('filament-document-signing::signing.admin.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['signer', 'actor']))
            ->defaultSort('id', 'asc')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('created_at')->label($t('when'))->dateTime('Y-m-d H:i:s')->size('sm'),
                TextColumn::make('type')->label($t('event'))->badge(),
                TextColumn::make('who')->label($t('who'))
                    ->state(fn (SigningEvent $record): string => $record->signer
                        ? $record->signer->name.' <'.$record->signer->email.'>'
                        : (string) ($record->actor?->getAttribute('name') ?? $t('system'))),
                TextColumn::make('ip_address')->label($t('ip'))->placeholder('—'),
                TextColumn::make('user_agent')->limit(40)->tooltip(fn (SigningEvent $record) => $record->user_agent)->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ]);
    }
}
