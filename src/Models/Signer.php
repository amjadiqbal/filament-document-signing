<?php

namespace AmjadIqbal\FilamentDocumentSigning\Models;

use AmjadIqbal\FilamentDocumentSigning\Enums\SignerStatus;
use AmjadIqbal\FilamentDocumentSigning\Enums\SigningOrder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $ulid
 * @property int $signing_request_id
 * @property int $position
 * @property string $name
 * @property string $email
 * @property SignerStatus $status
 * @property string $link_key
 * @property string|null $signed_name
 * @property string|null $signature_method
 * @property string|null $signature_path
 * @property string|null $signature_sha256
 * @property string|null $decline_reason
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $notified_at
 * @property Carbon|null $viewed_at
 * @property Carbon|null $consented_at
 * @property Carbon|null $signed_at
 * @property Carbon|null $declined_at
 * @property-read SigningRequest $request
 */
class Signer extends Model
{
    use HasUlids;

    protected $table = 'document_signing_signers';

    protected $guarded = ['id'];

    protected $hidden = ['link_key'];

    protected function casts(): array
    {
        return [
            'status' => SignerStatus::class,
            'position' => 'integer',
            'notified_at' => 'datetime',
            'viewed_at' => 'datetime',
            'consented_at' => 'datetime',
            'signed_at' => 'datetime',
            'declined_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Signer $signer): void {
            $signer->link_key ??= static::newLinkKey();
        });
    }

    public static function newLinkKey(): string
    {
        return Str::random(40);
    }

    /**
     * @return array<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(config('filament-document-signing.models.request', SigningRequest::class), 'signing_request_id');
    }

    /**
     * Whether this signer may sign now (their turn, request open).
     */
    public function canSignNow(): bool
    {
        $request = $this->request;

        if (! $request->isOpen() || ! $this->status->isPending()) {
            return false;
        }

        if ($request->order === SigningOrder::Sequential) {
            return $request->currentSigners()->first()?->is($this) ?? false;
        }

        return true;
    }

    /**
     * The signed, expiring link the signer opens. It holds no personal data: an opaque id, a
     * random key that can be replaced, and Laravel's signature. It lasts until the request expires.
     */
    public function signingUrl(): string
    {
        return $this->signedRoute('document-signing.show');
    }

    public function documentUrl(): string
    {
        return $this->signedRoute('document-signing.document');
    }

    public function signedDocumentUrl(): string
    {
        return $this->signedRoute('document-signing.signed');
    }

    protected function signedRoute(string $name): string
    {
        $parameters = ['signer' => $this->ulid, 'key' => $this->link_key];
        $expires = $this->request->expires_at;

        // A finished request keeps its links readable for 30 days so signers can fetch their copy.
        if ($expires === null || ! $this->request->isOpen()) {
            $expires = Carbon::now()->addDays(30)->startOfDay();
        }

        return URL::temporarySignedRoute($name, $expires, $parameters);
    }
}
