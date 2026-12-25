<?php

namespace AmjadIqbal\FilamentDocumentSigning\Events;

use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SignerDeclined
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public Signer $signer) {}
}
