<?php

namespace AmjadIqbal\FilamentDocumentSigning\Resources;

use AmjadIqbal\FilamentDocumentSigning\Actions\DownloadSignedPdfAction;
use AmjadIqbal\FilamentDocumentSigning\Actions\RemindSignersAction;
use AmjadIqbal\FilamentDocumentSigning\Actions\VoidSigningRequestAction;
use AmjadIqbal\FilamentDocumentSigning\DocumentSigningPlugin;
use AmjadIqbal\FilamentDocumentSigning\Enums\RequestStatus;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\Pages\ListSigningRequests;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\Pages\ViewSigningRequest;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\RelationManagers\EventsRelationManager;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\RelationManagers\SignersRelationManager;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Throwable;
use UnitEnum;

class SigningRequestResource extends Resource
{
    protected static ?string $model = SigningRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $slug = 'signing-requests';

    public static function getModel(): string
    {
        return config('filament-document-signing.models.request', SigningRequest::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('filament-document-signing::signing.admin.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('filament-document-signing::signing.admin.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament-document-signing::signing.admin.models');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::plugin()?->getNavigationGroup() ?? parent::getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return static::plugin()?->getNavigationSort() ?? parent::getNavigationSort();
    }

    public static function getNavigationBadge(): ?string
    {
        $open = static::getModel()::query()->where('status', RequestStatus::Sent->value)->count();

        return $open > 0 ? (string) $open : null;
    }

    protected static function plugin(): ?DocumentSigningPlugin
    {
        try {
            $panel = Filament::getCurrentOrDefaultPanel();
            $plugin = $panel?->hasPlugin(DocumentSigningPlugin::ID) ? $panel->getPlugin(DocumentSigningPlugin::ID) : null;

            return $plugin instanceof DocumentSigningPlugin ? $plugin : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The view page of a request, or null when no panel registers this resource.
     */
    public static function urlFor(SigningRequest $request): ?string
    {
        try {
            foreach (Filament::getPanels() as $panel) {
                $plugin = $panel->hasPlugin(DocumentSigningPlugin::ID) ? $panel->getPlugin(DocumentSigningPlugin::ID) : null;

                if ($plugin instanceof DocumentSigningPlugin && $plugin->hasResource()) {
                    return static::getUrl('view', ['record' => $request], panel: $panel->getId());
                }
            }
        } catch (Throwable) {
        }

        return null;
    }

    public static function infolist(Schema $schema): Schema
    {
        $t = fn (string $key) => __('filament-document-signing::signing.admin.'.$key);

        return $schema->components([
            Section::make($t('details'))->columnSpanFull()->columns(['default' => 1, 'sm' => 2, 'lg' => 4])->schema([
                TextEntry::make('title')->label($t('title'))->columnSpan(['default' => 1, 'sm' => 2, 'lg' => 3]),
                TextEntry::make('status')->label($t('status'))->badge(),
                TextEntry::make('order')->label($t('order')),
                TextEntry::make('progress')->label($t('progress'))
                    ->state(fn (SigningRequest $record): string => $record->signedCount().' / '.$record->signers->count()),
                TextEntry::make('sender.name')->label($t('sender'))->placeholder('—'),
                TextEntry::make('created_at')->label($t('created'))->dateTime(),
                TextEntry::make('expires_at')->label($t('expires_at'))->dateTime()->placeholder('—'),
                TextEntry::make('completed_at')->label($t('completed_at'))->dateTime()->placeholder('—'),
                TextEntry::make('message')->label($t('message'))->columnSpanFull()->placeholder('—'),
                TextEntry::make('void_reason')->label($t('void_reason'))->columnSpanFull()->visible(fn (SigningRequest $record): bool => filled($record->void_reason)),
            ]),
            Section::make($t('hashes'))->columnSpanFull()->columns(1)->collapsible()->schema([
                TextEntry::make('original_sha256')->label($t('original_hash'))->fontFamily('mono')->copyable(),
                TextEntry::make('stamped_sha256')->label($t('stamped_hash'))->fontFamily('mono')->copyable()->placeholder('—'),
                TextEntry::make('signed_sha256')->label($t('signed_hash'))->fontFamily('mono')->copyable()->placeholder('—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('filament-document-signing::signing.admin.'.$key);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['signers', 'sender']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->label($t('title'))->searchable()->limit(60)->weight('medium'),
                TextColumn::make('status')->label($t('status'))->badge(),
                TextColumn::make('progress')->label($t('progress'))
                    ->state(fn (SigningRequest $record): string => $record->signedCount().' / '.$record->signers->count()),
                TextColumn::make('signers.email')->label($t('signers'))->listWithLineBreaks()->limitList(2)->expandableLimitedList()->searchable(),
                TextColumn::make('created_at')->label($t('created'))->since()->dateTimeTooltip()->sortable(),
                TextColumn::make('expires_at')->label($t('expires_at'))->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label($t('status'))->options(RequestStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                DownloadSignedPdfAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            SignersRelationManager::class,
            EventsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSigningRequests::route('/'),
            'view' => ViewSigningRequest::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * @return array<Action>
     */
    public static function requestActions(): array
    {
        return [
            RemindSignersAction::make(),
            DownloadSignedPdfAction::make(),
            DownloadSignedPdfAction::make('downloadOriginalPdf')->original(),
            VoidSigningRequestAction::make(),
        ];
    }
}
