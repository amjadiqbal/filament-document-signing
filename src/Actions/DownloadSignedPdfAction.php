<?php

namespace AmjadIqbal\FilamentDocumentSigning\Actions;

use AmjadIqbal\FilamentDocumentSigning\Enums\EventType;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use AmjadIqbal\FilamentRecordPdf\Support\Authorizer;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download the signed PDF, or with ->original() the file as it was sent.
 */
class DownloadSignedPdfAction extends Action
{
    protected bool $original = false;

    public static function getDefaultName(): ?string
    {
        return 'downloadSignedPdf';
    }

    public function original(bool $condition = true): static
    {
        $this->original = $condition;
        $this->label(__('filament-document-signing::signing.admin.'.($condition ? 'download_original' : 'download_signed')));
        $this->color($condition ? 'gray' : 'primary');

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-document-signing::signing.admin.download_signed'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(fn (SigningRequest $record): bool => $this->original || filled($record->signed_path))
            ->authorize(fn (SigningRequest $record): bool => Gate::forUser(Authorizer::user())->allows('download', $record))
            ->action(function (SigningRequest $record): StreamedResponse {
                $path = $this->original ? $record->original_path : (string) $record->signed_path;
                $user = Authorizer::user();
                app(SigningManager::class)->log($record, EventType::Downloaded, actor: $user instanceof Model ? $user : null, meta: ['file' => $this->original ? 'original' : 'signed']);
                $name = (Str::slug($record->title) ?: 'document').($this->original ? '' : '-signed').'.pdf';

                return Storage::disk($record->disk)->download($path, $name, ['Content-Type' => 'application/pdf']);
            });
    }
}
