<?php

namespace AmjadIqbal\FilamentDocumentSigning\Actions;

use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use AmjadIqbal\FilamentRecordPdf\Support\Authorizer;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class ReplaceSigningLinkAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'replaceSigningLink';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $t = fn (string $key) => __('filament-document-signing::signing.admin.'.$key);

        $this->label($t('replace_link'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->requiresConfirmation()
            ->modalIconColor('gray')
            ->modalDescription($t('replace_link_body'))
            ->visible(fn (Signer $record): bool => $record->request->isOpen() && $record->status->isPending())
            ->authorize(fn (Signer $record): bool => Gate::forUser(Authorizer::user())->allows('replaceLink', $record->request))
            ->action(function (Signer $record) use ($t): void {
                $user = Authorizer::user();
                app(SigningManager::class)->replaceLink($record, $user instanceof Model ? $user : null);
                Notification::make()->success()->title($t('link_replaced'))->send();
            });
    }
}
