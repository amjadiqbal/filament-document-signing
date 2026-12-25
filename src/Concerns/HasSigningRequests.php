<?php

namespace AmjadIqbal\FilamentDocumentSigning\Concerns;

use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Add to any model that documents are sent for signature from.
 */
trait HasSigningRequests
{
    public function signingRequests(): MorphMany
    {
        return $this->morphMany(config('filament-document-signing.models.request', SigningRequest::class), 'signable')->latest('id');
    }

    public function latestSigningRequest(): MorphOne
    {
        return $this->morphOne(config('filament-document-signing.models.request', SigningRequest::class), 'signable')->latestOfMany();
    }
}
