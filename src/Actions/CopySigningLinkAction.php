<?php

namespace AmjadIqbal\FilamentDocumentSigning\Actions;

use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use AmjadIqbal\FilamentRecordPdf\Support\Authorizer;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Show a signer's private link, to share by another channel. Each open is logged.
 */
class CopySigningLinkAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'copySigningLink';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $t = fn (string $key, array $r = []) => __('filament-document-signing::signing.admin.'.$key, $r);

        $this->label($t('copy_link'))
            ->icon(Heroicon::OutlinedLink)
            ->color('gray')
            ->visible(fn (Signer $record): bool => $record->canSignNow())
            ->authorize(fn (Signer $record): bool => Gate::forUser(Authorizer::user())->allows('copyLink', $record->request))
            ->modalHeading(fn (Signer $record): string => $t('copy_link_heading', ['name' => $record->name]))
            ->modalDescription(fn (Signer $record): string => $t('copy_link_body', ['name' => $record->name]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('filament-document-signing::signing.admin.close'))
            ->fillForm(function (Signer $record): array {
                $user = Authorizer::user();

                return ['link' => app(SigningManager::class)->linkCopied($record, $user instanceof Model ? $user : null)];
            })
            ->schema([
                TextInput::make('link')->label($t('link'))->readOnly()->copyable(),
            ]);
    }
}
