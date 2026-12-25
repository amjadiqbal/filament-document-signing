<?php

namespace AmjadIqbal\FilamentDocumentSigning\Actions;

use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Upload any PDF and see whether its SHA-256 matches a signed (or original) file sent from here.
 */
class VerifyPdfAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'verifySignedPdf';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $t = fn (string $key, array $r = []) => __('filament-document-signing::signing.admin.'.$key, $r);

        $this->label($t('verify'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->color('gray')
            ->modalHeading($t('verify_heading'))
            ->modalSubmitActionLabel($t('verify'))
            ->schema([
                FileUpload::make('file')->label($t('verify_file'))->acceptedFileTypes(['application/pdf'])
                    ->maxSize((int) config('filament-document-signing.upload_max_kb', 20480))->storeFiles(false)->required(),
            ])
            ->action(function (array $data) use ($t): void {
                $file = is_array($data['file']) ? reset($data['file']) : $data['file'];
                $hash = $file instanceof TemporaryUploadedFile ? hash('sha256', (string) $file->get()) : '';
                $class = config('filament-document-signing.models.request', SigningRequest::class);

                if ($hash !== '' && $match = $class::query()->where('signed_sha256', $hash)->first()) {
                    Notification::make()->success()->title($t('verify_match', ['title' => $match->title]))->body($hash)->persistent()->send();

                    return;
                }

                if ($hash !== '' && $match = $class::query()->where('original_sha256', $hash)->first()) {
                    Notification::make()->info()->title($t('verify_original', ['title' => $match->title]))->body($hash)->persistent()->send();

                    return;
                }

                Notification::make()->danger()->title($t('verify_none'))->body($hash)->persistent()->send();
            });
    }
}
