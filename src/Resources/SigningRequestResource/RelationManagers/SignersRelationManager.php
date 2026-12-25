<?php

namespace AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\RelationManagers;

use AmjadIqbal\FilamentDocumentSigning\Actions\CopySigningLinkAction;
use AmjadIqbal\FilamentDocumentSigning\Actions\ReplaceSigningLinkAction;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Filament\Actions\ActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SignersRelationManager extends RelationManager
{
    protected static string $relationship = 'signers';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('filament-document-signing::signing.admin.signers');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $t = fn (string $key) => __('filament-document-signing::signing.admin.'.$key);

        return $table
            ->recordTitleAttribute('name')
            ->paginated(false)
            ->columns([
                TextColumn::make('position')->label($t('position'))->width('3rem'),
                TextColumn::make('name')->label($t('name'))->weight('medium')
                    ->description(fn ($record) => $record->signed_name && $record->signed_name !== $record->name ? $record->signed_name : null),
                TextColumn::make('email')->label($t('email'))->copyable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('viewed_at')->label($t('viewed_at'))->since()->dateTimeTooltip()->placeholder('—'),
                TextColumn::make('signed_at')->label($t('signed_at'))->since()->dateTimeTooltip()->placeholder('—'),
                TextColumn::make('signature_method')->label($t('method'))
                    ->formatStateUsing(fn (?string $state) => $state ? __('filament-document-signing::signing.certificate.method_'.$state) : null)->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ip_address')->label($t('ip'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('decline_reason')->label($t('decline_reason'))->wrap()->placeholder('—')
                    ->visible(fn (): bool => ($owner = $this->getOwnerRecord()) instanceof SigningRequest && $owner->signers()->whereNotNull('decline_reason')->exists()),
            ])
            ->recordActions([
                ActionGroup::make([
                    CopySigningLinkAction::make(),
                    ReplaceSigningLinkAction::make(),
                ]),
            ]);
    }
}
