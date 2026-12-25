<?php

declare(strict_types=1);

namespace AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures;

use AmjadIqbal\FilamentDocumentSigning\Concerns\HasSigningRequests;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $number
 * @property string $client
 * @property string $client_email
 */
class Contract extends Model
{
    use HasSigningRequests;

    protected $guarded = [];
}
