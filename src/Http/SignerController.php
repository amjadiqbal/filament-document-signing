<?php

namespace AmjadIqbal\FilamentDocumentSigning\Http;

use AmjadIqbal\FilamentDocumentSigning\Enums\EventType;
use AmjadIqbal\FilamentDocumentSigning\Enums\RequestStatus;
use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public signer pages. Every route is behind Laravel's signed-URL check, rate limiting and
 * the signer's own random link key; POSTs also pass the web group's CSRF check.
 */
class SignerController extends Controller
{
    public function __construct(protected SigningManager $manager) {}

    public function show(Request $http, string $signer, string $key): Response
    {
        $model = $this->resolve($signer, $key);
        $request = $model->request->load('signers');

        if ($model->canSignNow()) {
            $this->manager->recordView($model, $http);
        }

        return $this->private(response()->view('filament-document-signing::signer.page', [
            'signer' => $model,
            'request' => $request,
            'state' => $this->state($model),
            'documentUrl' => $model->documentUrl(),
            'signedUrl' => $request->status === RequestStatus::Completed ? $model->signedDocumentUrl() : null,
            'action' => URL::temporarySignedRoute('document-signing.sign', $this->expiry($http), ['signer' => $model->ulid, 'key' => $model->link_key]),
            'declineAction' => URL::temporarySignedRoute('document-signing.decline', $this->expiry($http), ['signer' => $model->ulid, 'key' => $model->link_key]),
            'accent' => $this->accent(),
        ]));
    }

    public function document(Request $http, string $signer, string $key): Response
    {
        $model = $this->resolve($signer, $key);
        $request = $model->request;
        $this->manager->recordDocumentOpened($model, $http);

        $response = response((string) Storage::disk($request->disk)->get($request->original_path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->filename($request->title).'.pdf"',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);

        return $this->private($response);
    }

    public function signed(Request $http, string $signer, string $key): Response
    {
        $model = $this->resolve($signer, $key);
        $request = $model->request;

        abort_unless($request->status === RequestStatus::Completed && $request->signed_path, 404);

        $this->manager->log($request, EventType::Downloaded, $model, http: $http);

        return $this->private(response((string) Storage::disk($request->disk)->get($request->signed_path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($request->title).'-signed.pdf"',
        ]));
    }

    public function sign(Request $http, string $signer, string $key): RedirectResponse
    {
        $model = $this->resolve($signer, $key);

        // Errors go back to the signing page, never to "the previous URL": the PDF iframe's own GET
        // request is stored as the previous URL, so a plain back() would open the PDF instead.
        try {
            $data = $http->validate([
                'signed_name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'string', 'max:254'],
                'method' => ['required', 'in:drawn,typed'],
                'signature' => ['required', 'string', 'max:600000'],
                'consent' => ['accepted'],
            ], [
                'consent.accepted' => __('filament-document-signing::signing.signer.errors.consent'),
                'signature.required' => __('filament-document-signing::signing.signer.errors.signature'),
            ]);

            $this->manager->sign($model, $data['signed_name'], $data['email'], $data['method'], $data['signature'], true, $http);
        } catch (ValidationException $e) {
            throw $e->redirectTo($model->signingUrl());
        }

        return redirect()->to($model->signingUrl())->with('document-signing.done', 'signed');
    }

    public function decline(Request $http, string $signer, string $key): RedirectResponse
    {
        $model = $this->resolve($signer, $key);
        try {
            $data = $http->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);
            $this->manager->decline($model, $data['reason'], $http);
        } catch (ValidationException $e) {
            throw $e->redirectTo($model->signingUrl());
        }

        return redirect()->to($model->signingUrl())->with('document-signing.done', 'declined');
    }

    public function font(): Response
    {
        return response((string) file_get_contents(__DIR__.'/../../resources/fonts/HerrVonMuellerhoff-Regular.ttf'), 200, [
            'Content-Type' => 'font/ttf',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    protected function resolve(string $signer, string $key): Signer
    {
        $class = config('filament-document-signing.models.signer', Signer::class);

        /** @var Signer|null $model */
        $model = $class::query()->where('ulid', $signer)->first();

        abort_if($model === null || ! hash_equals($model->link_key, $key), 404);

        $request = $model->request;

        // An overdue request is closed on first visit, even before the scheduler runs.
        if ($request->status === RequestStatus::Sent && $request->isPastExpiry()) {
            $this->manager->expire($request);
            $model->unsetRelation('request');
        }

        return $model;
    }

    /**
     * What the page shows: sign, waiting for an earlier signer, done, or closed.
     */
    protected function state(Signer $signer): string
    {
        $request = $signer->request;

        return match (true) {
            $request->status === RequestStatus::Completed => 'completed',
            $signer->status->value === 'signed' => 'signed',
            $signer->status->value === 'declined' => 'you-declined',
            $request->status === RequestStatus::Declined => 'declined',
            $request->status === RequestStatus::Voided => 'voided',
            $request->status === RequestStatus::Expired => 'expired',
            $signer->canSignNow() => 'sign',
            default => 'waiting',
        };
    }

    protected function expiry(Request $http): \DateTimeInterface
    {
        $expires = (int) $http->query('expires', 0);

        return $expires > time() ? (new \DateTimeImmutable)->setTimestamp($expires) : now()->addHour();
    }

    protected function accent(): string
    {
        $accent = (string) (config('filament-document-signing.accent_color') ?: '#1d4ed8');

        // Only plain CSS colour syntax reaches the page's style block.
        return preg_match('/^(#[0-9a-fA-F]{3,8}|(rgb|hsl|oklch)a?\([0-9.,%\s\/a-z-]+\))$/', $accent) ? $accent : '#1d4ed8';
    }

    protected function filename(string $title): string
    {
        return Str::slug($title) ?: 'document';
    }

    protected function private(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
