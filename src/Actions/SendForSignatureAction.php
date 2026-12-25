<?php

namespace AmjadIqbal\FilamentDocumentSigning\Actions;

use AmjadIqbal\FilamentDocumentSigning\Enums\SigningOrder;
use AmjadIqbal\FilamentDocumentSigning\Exceptions\DocumentNotStampable;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use AmjadIqbal\FilamentRecordPdf\Concerns\InteractsWithRecordPdf;
use AmjadIqbal\FilamentRecordPdf\Support\Authorizer;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Send this record as a PDF (rendered by Record PDF from a Blade view), or an uploaded PDF,
 * to one or more signers. Works as a record action, or with no record (upload only).
 */
class SendForSignatureAction extends Action
{
    use InteractsWithRecordPdf;

    /** @var array<int, array{name: string, email: string}>|Closure|null */
    protected array|Closure|null $defaultSigners = null;

    protected string|Closure|null $defaultTitle = null;

    protected string|Closure|null $defaultMessage = null;

    protected bool|Closure $allowRecordPdf = true;

    protected bool|Closure $allowUpload = true;

    public static function getDefaultName(): ?string
    {
        return 'sendForSignature';
    }

    protected function getDefaultPdfAbilities(): array
    {
        return ['sendForSignature', 'update'];
    }

    /**
     * @param  array<int, array{name: string, email: string}>|Closure|null  $signers
     */
    public function defaultSigners(array|Closure|null $signers): static
    {
        $this->defaultSigners = $signers;

        return $this;
    }

    public function defaultTitle(string|Closure|null $title): static
    {
        $this->defaultTitle = $title;

        return $this;
    }

    public function defaultMessage(string|Closure|null $message): static
    {
        $this->defaultMessage = $message;

        return $this;
    }

    /**
     * Offer "This record as a PDF" (needs a record). On by default.
     */
    public function allowRecordPdf(bool|Closure $condition = true): static
    {
        $this->allowRecordPdf = $condition;

        return $this;
    }

    /**
     * Offer "Upload a PDF". On by default.
     */
    public function allowUpload(bool|Closure $condition = true): static
    {
        $this->allowUpload = $condition;

        return $this;
    }

    /**
     * @return array<string, string>
     */
    protected function sourceOptions(?Model $record): array
    {
        $options = [];

        if ($record && $this->evaluate($this->allowRecordPdf)) {
            $options['record'] = __('filament-document-signing::signing.admin.source_record');
        }

        if ($this->evaluate($this->allowUpload)) {
            $options['upload'] = __('filament-document-signing::signing.admin.source_upload');
        }

        return $options;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $t = fn (string $key, array $r = []) => __('filament-document-signing::signing.admin.'.$key, $r);

        $this->label($t('send'));
        $this->icon(Heroicon::OutlinedPencilSquare);
        $this->modalHeading($t('send_heading'));
        $this->modalSubmitActionLabel($t('send_submit'));
        $this->modalWidth('2xl');

        $this->authorize(function (?Model $record): bool {
            if ($record === null) {
                return Authorizer::allowsModel(config('filament-document-signing.models.request'), ['create']);
            }

            return $this->canAccessRecordPdf($record);
        });

        $this->schema(fn (?Model $record): array => [
            ToggleButtons::make('source')
                ->label($t('source'))
                ->options($this->sourceOptions($record))
                ->default(array_key_first($this->sourceOptions($record)))
                ->inline()
                ->required()
                ->live()
                ->hidden(count($this->sourceOptions($record)) < 2),

            FileUpload::make('file')
                ->label($t('upload'))
                ->acceptedFileTypes(['application/pdf'])
                ->maxSize((int) config('filament-document-signing.upload_max_kb', 20480))
                ->storeFiles(false)
                ->required(fn (Get $get): bool => ($get('source') ?? array_key_first($this->sourceOptions($record))) === 'upload')
                ->visible(fn (Get $get): bool => ($get('source') ?? array_key_first($this->sourceOptions($record))) === 'upload'),

            TextInput::make('title')
                ->label($t('title'))
                ->helperText($t('title_hint'))
                ->required()
                ->maxLength(250)
                ->default(fn (): ?string => $record ? (string) ($this->evaluateForRecord($this->defaultTitle, $record) ?? $this->getRecordTitle($record)) : $this->evaluate($this->defaultTitle)),

            Repeater::make('signers')
                ->label($t('signers'))
                ->schema([
                    TextInput::make('name')->label($t('name'))->required()->maxLength(120),
                    TextInput::make('email')->label($t('email'))->email()->required()->maxLength(254)->distinct(),
                ])
                ->columns(2)
                ->minItems(1)
                ->maxItems((int) config('filament-document-signing.max_signers', 10))
                ->reorderable()
                ->addActionLabel($t('add_signer'))
                ->default(fn (): array => $this->resolveDefaultSigners($record)),

            Grid::make(3)->schema([
                ToggleButtons::make('order')
                    ->label($t('order'))
                    ->options(SigningOrder::class)
                    ->default(config('filament-document-signing.defaults.order', 'parallel'))
                    ->inline()
                    ->required(),
                TextInput::make('expires_in_days')
                    ->label($t('expires_in_days'))
                    ->numeric()->integer()->minValue(1)->maxValue(365)->required()
                    ->default((int) config('filament-document-signing.defaults.expires_in_days', 14)),
                TextInput::make('remind_every_days')
                    ->label($t('remind_every_days'))
                    ->helperText($t('remind_hint'))
                    ->numeric()->integer()->minValue(0)->maxValue(30)->required()
                    ->default((int) config('filament-document-signing.defaults.remind_every_days', 3)),
            ]),

            Textarea::make('message')
                ->label($t('message'))
                ->rows(3)
                ->maxLength(2000)
                ->default(fn (): ?string => $record ? $this->evaluateForRecord($this->defaultMessage, $record) : $this->evaluate($this->defaultMessage)),
        ]);

        $this->action(function (array $data, ?Model $record, Action $action, mixed $livewire) use ($t): void {
            $source = $data['source'] ?? array_key_first($this->sourceOptions($record));

            try {
                if ($source === 'record' && $record) {
                    $pdf = $this->renderPdf($record);
                    $name = preg_replace('/(\.pdf)+$/i', '', $this->getPdfFilename($record)).'.pdf';
                } else {
                    $file = is_array($data['file'] ?? null) ? reset($data['file']) : ($data['file'] ?? null);
                    if (! $file instanceof TemporaryUploadedFile) {
                        throw new InvalidArgumentException(__('filament-document-signing::signing.errors.not_pdf'));
                    }
                    $pdf = (string) $file->get();
                    $name = $file->getClientOriginalName();
                    $source = 'upload';
                }

                $request = app(SigningManager::class)->send(
                    pdf: $pdf,
                    title: (string) $data['title'],
                    signers: array_values((array) $data['signers']),
                    order: SigningOrder::from((string) ($data['order'] instanceof SigningOrder ? $data['order']->value : $data['order'])),
                    message: $data['message'] ?? null,
                    expiresInDays: (int) $data['expires_in_days'],
                    remindEveryDays: (int) $data['remind_every_days'],
                    signable: $record,
                    sender: Authorizer::user() instanceof Model ? Authorizer::user() : null,
                    originalName: $name,
                    source: $source,
                );
            } catch (DocumentNotStampable|InvalidArgumentException $e) {
                Notification::make()->danger()->title($t('failed'))->body($e->getMessage())->send();
                $action->halt();

                return;
            }

            $notified = $request->signers()->whereNotNull('notified_at')->get();
            $notification = Notification::make()->success()->title($t('sent'))
                ->body($request->order === SigningOrder::Sequential && $request->signers()->count() > 1
                    ? $t('sent_body_sequential', ['name' => (string) $notified->first()?->getAttribute('name')])
                    : trans_choice('filament-document-signing::signing.admin.sent_body', $notified->count(), ['count' => $notified->count()]));

            if ($url = SigningRequestResource::urlFor($request)) {
                $notification->actions([Action::make('view')->label(__('filament-document-signing::signing.notifications.view'))->url($url)]);
            }

            $notification->send();

            if (is_object($livewire) && method_exists($livewire, 'dispatch')) {
                $livewire->dispatch('document-signing-changed');
            }
        });
    }

    /**
     * @return array<int, array{name: string, email: string}>
     */
    protected function resolveDefaultSigners(?Model $record): array
    {
        $signers = $record
            ? $this->evaluateForRecord($this->defaultSigners, $record)
            : $this->evaluate($this->defaultSigners);

        return array_values(array_map(fn ($s) => ['name' => (string) ($s['name'] ?? ''), 'email' => (string) ($s['email'] ?? '')], (array) ($signers ?: [['name' => '', 'email' => '']])));
    }
}
