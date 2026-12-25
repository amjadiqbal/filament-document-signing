<?php

namespace AmjadIqbal\FilamentDocumentSigning;

use AmjadIqbal\FilamentDocumentSigning\Enums\EventType;
use AmjadIqbal\FilamentDocumentSigning\Enums\RequestStatus;
use AmjadIqbal\FilamentDocumentSigning\Enums\SignerStatus;
use AmjadIqbal\FilamentDocumentSigning\Enums\SigningOrder;
use AmjadIqbal\FilamentDocumentSigning\Events\SignerDeclined;
use AmjadIqbal\FilamentDocumentSigning\Events\SignerSigned;
use AmjadIqbal\FilamentDocumentSigning\Events\SigningRequestCompleted;
use AmjadIqbal\FilamentDocumentSigning\Events\SigningRequestSent;
use AmjadIqbal\FilamentDocumentSigning\Events\SigningRequestVoided;
use AmjadIqbal\FilamentDocumentSigning\Jobs\FinalizeSigningRequest;
use AmjadIqbal\FilamentDocumentSigning\Mail\SigningClosedMail;
use AmjadIqbal\FilamentDocumentSigning\Mail\SigningCompletedMail;
use AmjadIqbal\FilamentDocumentSigning\Mail\SigningInvitationMail;
use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningEvent;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\Pdf\SignedPdfBuilder;
use AmjadIqbal\FilamentDocumentSigning\Pdf\Stampable;
use AmjadIqbal\FilamentDocumentSigning\Support\SenderNotifier;
use AmjadIqbal\FilamentDocumentSigning\Support\SignatureImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class SigningManager
{
    public function __construct(protected SignedPdfBuilder $builder) {}

    /**
     * Create a request and email the first signer(s).
     *
     * @param  array<int, array{name: string, email: string}>  $signers
     */
    public function send(
        string $pdf,
        string $title,
        array $signers,
        SigningOrder $order = SigningOrder::Parallel,
        ?string $message = null,
        ?int $expiresInDays = null,
        int $remindEveryDays = 0,
        ?Model $signable = null,
        ?Model $sender = null,
        ?string $originalName = null,
        string $source = 'upload',
    ): SigningRequest {
        $signers = $this->cleanSigners($signers);
        $pages = Stampable::pageCount($pdf);
        $expiresInDays ??= (int) config('filament-document-signing.defaults.expires_in_days', 14);

        $requestClass = config('filament-document-signing.models.request', SigningRequest::class);
        $disk = (string) config('filament-document-signing.disk', 'local');

        /** @var SigningRequest $request */
        $request = new $requestClass;
        $request->ulid = strtolower((string) Str::ulid());
        $path = trim((string) config('filament-document-signing.directory', 'document-signing'), '/').'/'.$request->ulid.'/original.pdf';
        Storage::disk($disk)->put($path, $pdf);

        DB::transaction(function () use ($request, $title, $message, $order, $expiresInDays, $remindEveryDays, $signable, $sender, $originalName, $source, $disk, $path, $pdf, $pages, $signers): void {
            $request->fill([
                'title' => Str::limit(trim($title), 250, ''),
                'message' => $message !== null && trim($message) !== '' ? trim($message) : null,
                'order' => $order,
                'status' => RequestStatus::Sent,
                'source' => $source,
                'disk' => $disk,
                'original_path' => $path,
                'original_name' => $originalName ? Str::limit(basename($originalName), 250, '') : null,
                'original_sha256' => hash('sha256', $pdf),
                'page_count' => $pages,
                'remind_every_days' => max(0, $remindEveryDays),
                'expires_at' => $expiresInDays > 0 ? Carbon::now()->addDays($expiresInDays) : null,
            ]);

            if ($signable) {
                $request->signable()->associate($signable);
            }

            if ($sender) {
                $request->sender()->associate($sender);
            }

            $request->save();

            foreach ($signers as $i => $signer) {
                $request->signers()->create([
                    'position' => $i + 1,
                    'name' => $signer['name'],
                    'email' => $signer['email'],
                    'status' => SignerStatus::Waiting,
                ]);
            }

            $this->log($request, EventType::Created, actor: $sender, meta: [
                'original_sha256' => $request->original_sha256,
                'pages' => $pages,
                'signers' => count($signers),
                'order' => $order->value,
            ]);
        });

        $request->load('signers');
        $this->notifyCurrentSigners($request, $sender);
        event(new SigningRequestSent($request));

        return $request;
    }

    /**
     * @param  array<int, array{name?: mixed, email?: mixed}>  $signers
     * @return array<int, array{name: string, email: string}>
     */
    protected function cleanSigners(array $signers): array
    {
        $clean = [];
        $seen = [];

        foreach (array_values($signers) as $signer) {
            $name = trim((string) ($signer['name'] ?? ''));
            $email = Str::lower(trim((string) ($signer['email'] ?? '')));

            if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Every signer needs a name and a valid email address.');
            }

            if (isset($seen[$email])) {
                throw new InvalidArgumentException("The signer {$email} is listed twice.");
            }

            $seen[$email] = true;
            $clean[] = ['name' => Str::limit($name, 120, ''), 'email' => $email];
        }

        $max = (int) config('filament-document-signing.max_signers', 10);

        if ($clean === [] || count($clean) > $max) {
            throw new InvalidArgumentException("A request needs between 1 and {$max} signers.");
        }

        return $clean;
    }

    /**
     * Email every signer whose turn it is and who has not been emailed yet.
     */
    public function notifyCurrentSigners(SigningRequest $request, ?Model $actor = null): void
    {
        foreach ($request->currentSigners() as $signer) {
            if ($signer->notified_at !== null) {
                continue;
            }

            $signer->forceFill([
                'status' => $signer->status === SignerStatus::Waiting ? SignerStatus::Sent : $signer->status,
                'notified_at' => Carbon::now(),
            ])->save();

            $this->mail($signer->email, new SigningInvitationMail($signer));
            $this->log($request, EventType::Sent, $signer, $actor);
        }
    }

    public function recordView(Signer $signer, Request $http): void
    {
        if ($signer->viewed_at !== null) {
            return;
        }

        $signer->forceFill([
            'viewed_at' => Carbon::now(),
            'status' => $signer->status === SignerStatus::Sent ? SignerStatus::Viewed : $signer->status,
        ])->save();

        $this->log($signer->request, EventType::Viewed, $signer, http: $http);
    }

    public function recordDocumentOpened(Signer $signer, Request $http): void
    {
        // The signer page reloads its PDF frame on every visit; one entry per signer every 30 minutes
        // keeps the audit trail readable without losing the fact that they looked.
        $recent = $signer->request->events()
            ->where('type', EventType::DocumentOpened->value)
            ->where('signer_id', $signer->getKey())
            ->where('created_at', '>=', now()->subMinutes(30))
            ->exists();

        if ($recent) {
            return;
        }

        $this->log($signer->request, EventType::DocumentOpened, $signer, http: $http);
    }

    /**
     * @param  string  $method  'drawn' or 'typed', as posted by the signer page
     */
    public function sign(Signer $signer, string $signedName, string $email, string $method, string $signatureDataUrl, bool $consent, Request $http): void
    {
        if (! $consent) {
            throw ValidationException::withMessages(['consent' => __('filament-document-signing::signing.signer.errors.consent')]);
        }

        if (! hash_equals(Str::lower(trim($signer->email)), Str::lower(trim($email)))) {
            throw ValidationException::withMessages(['email' => __('filament-document-signing::signing.signer.errors.email')]);
        }

        $signedName = trim(preg_replace('/\s+/u', ' ', $signedName) ?? '');

        if (mb_strlen($signedName) < 2 || mb_strlen($signedName) > 120) {
            throw ValidationException::withMessages(['signed_name' => __('filament-document-signing::signing.signer.errors.name')]);
        }

        if (! in_array($method, ['drawn', 'typed'], true)) {
            throw ValidationException::withMessages(['signature' => __('filament-document-signing::signing.signer.errors.signature')]);
        }

        $png = SignatureImage::fromDataUrl($signatureDataUrl);

        $completed = DB::transaction(function () use ($signer, $signedName, $method, $png, $http): bool {
            $requestClass = config('filament-document-signing.models.request', SigningRequest::class);
            /** @var SigningRequest $request */
            $request = $requestClass::query()->lockForUpdate()->findOrFail($signer->signing_request_id);
            $signer->setRelation('request', $request);
            $signer->refresh();
            $signer->setRelation('request', $request->load('signers'));

            if (! $signer->canSignNow()) {
                throw ValidationException::withMessages(['signature' => __('filament-document-signing::signing.signer.errors.closed')]);
            }

            $path = dirname($request->original_path).'/signatures/'.$signer->ulid.'.png';
            Storage::disk($request->disk)->put($path, $png);
            $now = Carbon::now();

            $signer->forceFill([
                'status' => SignerStatus::Signed,
                'signed_name' => $signedName,
                'signature_method' => $method,
                'signature_path' => $path,
                'signature_sha256' => hash('sha256', $png),
                'ip_address' => $http->ip(),
                'user_agent' => Str::limit((string) $http->userAgent(), 500, ''),
                'consented_at' => $now,
                'signed_at' => $now,
            ])->save();

            $this->log($request, EventType::Signed, $signer, http: $http, meta: [
                'method' => $method,
                'signed_name' => $signedName,
                'signature_sha256' => $signer->signature_sha256,
                'consent' => true,
            ]);

            $request->load('signers');

            return $request->allSigned();
        });

        $request = $signer->request->fresh(['signers']);
        event(new SignerSigned($signer));
        SenderNotifier::signed($request, $signer);

        if ($completed) {
            // With the sync queue this runs now; a failure must not undo or hide the signature.
            try {
                FinalizeSigningRequest::dispatch($request->getKey());
            } catch (Throwable $e) {
                report($e);
            }

            return;
        }

        if ($request->order === SigningOrder::Sequential) {
            $this->notifyCurrentSigners($request);
        }
    }

    public function decline(Signer $signer, string $reason, Request $http): void
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages(['reason' => __('filament-document-signing::signing.signer.errors.reason')]);
        }

        if (! $signer->canSignNow()) {
            throw ValidationException::withMessages(['reason' => __('filament-document-signing::signing.signer.errors.closed')]);
        }

        $request = $signer->request;
        $now = Carbon::now();

        DB::transaction(function () use ($signer, $request, $reason, $http, $now): void {
            $signer->forceFill([
                'status' => SignerStatus::Declined,
                'decline_reason' => $reason,
                'declined_at' => $now,
                'ip_address' => $http->ip(),
                'user_agent' => Str::limit((string) $http->userAgent(), 500, ''),
            ])->save();

            $request->forceFill(['status' => RequestStatus::Declined, 'declined_at' => $now])->save();
            $this->log($request, EventType::Declined, $signer, http: $http, meta: ['reason' => $reason]);
        });

        $request->load('signers');
        $this->tellOthers($request, 'declined', $signer);
        SenderNotifier::declined($request, $signer);
        event(new SignerDeclined($signer));
    }

    public function void(SigningRequest $request, ?string $reason = null, ?Model $actor = null): void
    {
        if (! $request->status->isOpen()) {
            return;
        }

        $request->forceFill([
            'status' => RequestStatus::Voided,
            'voided_at' => Carbon::now(),
            'void_reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
        ])->save();

        $this->log($request, EventType::Voided, actor: $actor, meta: array_filter(['reason' => $request->void_reason]));
        $this->tellOthers($request->load('signers'), 'voided');
        event(new SigningRequestVoided($request));
    }

    /**
     * Email the current signers again. Returns how many were reminded.
     */
    public function remind(SigningRequest $request, ?Model $actor = null): int
    {
        if (! $request->isOpen()) {
            return 0;
        }

        $count = 0;

        foreach ($request->load('signers')->currentSigners() as $signer) {
            if ($signer->notified_at === null) {
                continue;
            }

            $this->mail($signer->email, new SigningInvitationMail($signer, reminder: true));
            $this->log($request, EventType::Reminded, $signer, $actor);
            $count++;
        }

        $request->forceFill(['last_reminded_at' => Carbon::now()])->save();

        return $count;
    }

    /**
     * Replace a signer's link (the old one stops working) and email the new one.
     */
    public function replaceLink(Signer $signer, ?Model $actor = null): void
    {
        $signer->forceFill(['link_key' => Signer::newLinkKey()])->save();
        $this->log($signer->request, EventType::LinkReplaced, $signer, $actor);

        if ($signer->notified_at !== null && $signer->canSignNow()) {
            $this->mail($signer->email, new SigningInvitationMail($signer));
        }
    }

    public function linkCopied(Signer $signer, ?Model $actor = null): string
    {
        $this->log($signer->request, EventType::LinkCopied, $signer, $actor);

        return $signer->signingUrl();
    }

    public function expire(SigningRequest $request): void
    {
        if ($request->status !== RequestStatus::Sent) {
            return;
        }

        $request->forceFill(['status' => RequestStatus::Expired])->save();
        $this->log($request, EventType::Expired);
        $this->tellOthers($request->load('signers'), 'expired');
    }

    /**
     * Build the signed PDF, attach it, and send everyone their copy.
     */
    public function finalize(SigningRequest $request): void
    {
        $request->load('signers', 'events');

        if ($request->status !== RequestStatus::Sent || ! $request->allSigned()) {
            return;
        }

        $result = $this->builder->build($request);
        $path = dirname($request->original_path).'/signed.pdf';
        Storage::disk($request->disk)->put($path, $result['bytes']);

        $request->forceFill([
            'status' => RequestStatus::Completed,
            'completed_at' => Carbon::now(),
            'signed_path' => $path,
            'stamped_sha256' => $result['stamped_sha256'],
            'signed_sha256' => $result['signed_sha256'],
        ])->save();

        $this->log($request, EventType::Completed, meta: [
            'stamped_sha256' => $result['stamped_sha256'],
            'signed_sha256' => $result['signed_sha256'],
        ]);

        $this->attachToMediaLibrary($request, $result['bytes']);

        foreach ($request->signers as $signer) {
            $this->mail($signer->email, new SigningCompletedMail($request, $signer->name, $signer));
        }

        SenderNotifier::completed($request);
        event(new SigningRequestCompleted($request));
    }

    /**
     * Expire overdue requests and send due reminders. Run by `document-signing:tick`.
     *
     * @return array{expired: int, reminded: int}
     */
    public function tick(): array
    {
        $requestClass = config('filament-document-signing.models.request', SigningRequest::class);
        $expired = 0;
        $reminded = 0;

        $requestClass::query()->where('status', RequestStatus::Sent->value)
            ->whereNotNull('expires_at')->where('expires_at', '<=', Carbon::now())
            ->each(function (SigningRequest $request) use (&$expired): void {
                $this->expire($request);
                $expired++;
            });

        $requestClass::query()->where('status', RequestStatus::Sent->value)->where('remind_every_days', '>', 0)
            ->each(function (SigningRequest $request) use (&$reminded): void {
                $last = $request->last_reminded_at ?? $request->load('signers')->currentSigners()->min('notified_at') ?? $request->created_at;

                if (Carbon::parse($last)->addDays($request->remind_every_days)->isPast()) {
                    $reminded += $this->remind($request);
                }
            });

        return ['expired' => $expired, 'reminded' => $reminded];
    }

    /**
     * @param  'declined'|'voided'|'expired'  $why
     */
    protected function tellOthers(SigningRequest $request, string $why, ?Signer $except = null): void
    {
        foreach ($request->signers as $signer) {
            if ($signer->notified_at === null || ($except && $signer->is($except)) || $signer->status === SignerStatus::Declined) {
                continue;
            }

            $this->mail($signer->email, new SigningClosedMail($request, $signer, $why));
        }
    }

    protected function attachToMediaLibrary(SigningRequest $request, string $bytes): void
    {
        $collection = config('filament-document-signing.media_collection');
        $record = $request->signable;

        if (! $collection || ! $record || ! method_exists($record, 'addMediaFromString')) {
            return;
        }

        try {
            $record->addMediaFromString($bytes)
                ->usingFileName(Str::slug($request->title ?: 'document').'-signed.pdf')
                ->toMediaCollection((string) $collection);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function mail(string $to, Mailable $mailable): void
    {
        $from = config('filament-document-signing.mail.from_address');

        if ($from) {
            $mailable->from($from, config('filament-document-signing.mail.from_name'));
        }

        Mail::to($to)->send($mailable);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(SigningRequest $request, EventType $type, ?Signer $signer = null, ?Model $actor = null, ?Request $http = null, array $meta = []): SigningEvent
    {
        $eventClass = config('filament-document-signing.models.event', SigningEvent::class);

        /** @var SigningEvent $event */
        $event = new $eventClass;
        $event->forceFill([
            'signing_request_id' => $request->getKey(),
            'signer_id' => $signer?->getKey(),
            'type' => $type,
            'ip_address' => $http?->ip(),
            'user_agent' => $http ? Str::limit((string) $http->userAgent(), 500, '') : null,
            'meta' => $meta === [] ? null : $meta,
            'created_at' => Carbon::now(),
        ]);

        if ($actor) {
            $event->actor()->associate($actor);
        }

        $event->save();

        return $event;
    }
}
