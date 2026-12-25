<?php

namespace AmjadIqbal\FilamentDocumentSigning\Jobs;

use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Builds the signed PDF once the last signer signs. Queued when a queue runs; with the sync
 * driver it runs right after the last signature.
 */
class FinalizeSigningRequest implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    public function __construct(public int|string $requestId) {}

    public function handle(SigningManager $manager): void
    {
        $class = config('filament-document-signing.models.request', SigningRequest::class);
        $request = $class::query()->find($this->requestId);

        if ($request) {
            $manager->finalize($request);
        }
    }
}
