<?php

namespace AmjadIqbal\FilamentDocumentSigning\Models;

use AmjadIqbal\FilamentDocumentSigning\Enums\EventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Append-only audit event.
 *
 * @property int $id
 * @property int $signing_request_id
 * @property int|null $signer_id
 * @property EventType $type
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property array<string, mixed>|null $meta
 * @property Carbon $created_at
 * @property-read Signer|null $signer
 * @property-read Model|null $actor
 */
class SigningEvent extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'document_signing_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => false);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(config('filament-document-signing.models.request', SigningRequest::class), 'signing_request_id');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(config('filament-document-signing.models.signer', Signer::class), 'signer_id');
    }

    public function actor(): MorphTo
    {
        return $this->morphTo();
    }
}
