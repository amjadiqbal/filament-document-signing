<?php

namespace AmjadIqbal\FilamentDocumentSigning\Actions;

use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use AmjadIqbal\FilamentRecordPdf\Support\Authorizer;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class VoidSigningRequestAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'voidSigningRequest';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $t = fn (string $key) => __('filament-document-signing::signing.admin.'.$key);

        $this->label($t('void'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->modalIconColor('gray')
            ->modalHeading($t('void_heading'))
            ->modalDescription($t('void_body'))
            ->schema([Textarea::make('reason')->label($t('void_reason'))->rows(2)->maxLength(1000)])
            ->visible(fn (SigningRequest $record): bool => $record->status->isOpen())
            ->authorize(fn (SigningRequest $record): bool => Gate::forUser(Authorizer::user())->allows('void', $record))
            ->action(function (SigningRequest $record, array $data) use ($t): void {
                $user = Authorizer::user();
                app(SigningManager::class)->void($record, $data['reason'] ?? null, $user instanceof Model ? $user : null);
                Notification::make()->success()->title($t('voided'))->send();
            });
    }
}
