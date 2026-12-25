<?php

namespace AmjadIqbal\FilamentDocumentSigning\Policies;

use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The default policy: anyone who can reach the panel may see and manage requests. Point
 * `filament-document-signing.policy` at your own class (or register one with Gate::policy)
 * to narrow it, for example to the sender only. Sending is checked on the record instead:
 * its policy's sendForSignature() or update().
 */
class SigningRequestPolicy
{
    public function viewAny(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function view(?Authenticatable $user, SigningRequest $request): bool
    {
        return $user !== null;
    }

    public function create(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function void(?Authenticatable $user, SigningRequest $request): bool
    {
        return $user !== null;
    }

    public function remind(?Authenticatable $user, SigningRequest $request): bool
    {
        return $user !== null;
    }

    public function download(?Authenticatable $user, SigningRequest $request): bool
    {
        return $user !== null;
    }

    public function copyLink(?Authenticatable $user, SigningRequest $request): bool
    {
        return $user !== null;
    }

    public function replaceLink(?Authenticatable $user, SigningRequest $request): bool
    {
        return $user !== null;
    }

    public function update(?Authenticatable $user, SigningRequest $request): bool
    {
        return false;
    }

    public function delete(?Authenticatable $user, SigningRequest $request): bool
    {
        return false;
    }

    public function deleteAny(?Authenticatable $user): bool
    {
        return false;
    }
}
