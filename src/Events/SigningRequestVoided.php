<?php

namespace AmjadIqbal\FilamentDocumentSigning\Events;

use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SigningRequestVoided
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public SigningRequest $request) {}
}
