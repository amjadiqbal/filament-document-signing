<?php

namespace AmjadIqbal\FilamentDocumentSigning\RelationManagers;

use AmjadIqbal\FilamentDocumentSigning\Actions\DownloadSignedPdfAction;
use AmjadIqbal\FilamentDocumentSigning\Actions\RemindSignersAction;
use AmjadIqbal\FilamentDocumentSigning\Actions\VoidSigningRequestAction;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

/**
 * Add to any resource whose model uses HasSigningRequests: the requests sent from this record.
 */
class SigningRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'signingRequests';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('filament-document-signing::signing.admin.navigation');
    }

    /** Re-render when a request is sent, voided or reminded elsewhere on the page. */
    #[On('document-signing-changed')]
    public function refreshAfterSigningChange(): void {}

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $t = fn (string $key) => __('filament-document-signing::signing.admin.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('signers'))
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')->label($t('title'))->weight('medium')->limit(50),
                TextColumn::make('status')->label($t('status'))->badge(),
                TextColumn::make('progress')->label($t('progress'))
                    ->state(fn (SigningRequest $record): string => $record->signedCount().' / '.$record->signers->count()),
                TextColumn::make('created_at')->label($t('created'))->since()->dateTimeTooltip(),
            ])
            ->recordActions([
                Action::make('open')->label(__('filament-document-signing::signing.notifications.view'))->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (SigningRequest $record): ?string => SigningRequestResource::urlFor($record))
                    ->visible(fn (SigningRequest $record): bool => SigningRequestResource::urlFor($record) !== null),
                ActionGroup::make([
                    DownloadSignedPdfAction::make(),
                    RemindSignersAction::make(),
                    VoidSigningRequestAction::make(),
                ]),
            ]);
    }
}
