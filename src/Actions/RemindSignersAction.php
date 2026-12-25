<?php

namespace AmjadIqbal\FilamentDocumentSigning\Actions;

use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use AmjadIqbal\FilamentRecordPdf\Support\Authorizer;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class RemindSignersAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'remindSigners';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-document-signing::signing.admin.remind'))
            ->icon(Heroicon::OutlinedBellAlert)
            ->color('gray')
            ->visible(fn (SigningRequest $record): bool => $record->isOpen())
            ->authorize(fn (SigningRequest $record): bool => Gate::forUser(Authorizer::user())->allows('remind', $record))
            ->action(function (SigningRequest $record): void {
                $user = Authorizer::user();
                $count = app(SigningManager::class)->remind($record, $user instanceof Model ? $user : null);
                Notification::make()->success()->title(__('filament-document-signing::signing.admin.reminded', ['count' => $count]))->send();
            });
    }
}
