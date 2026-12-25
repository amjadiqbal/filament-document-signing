<?php

namespace AmjadIqbal\FilamentDocumentSigning\Models;

use AmjadIqbal\FilamentDocumentSigning\Enums\RequestStatus;
use AmjadIqbal\FilamentDocumentSigning\Enums\SignerStatus;
use AmjadIqbal\FilamentDocumentSigning\Enums\SigningOrder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * One document sent to one or more signers (an "envelope").
 *
 * @property int $id
 * @property string $ulid
 * @property string $title
 * @property string|null $message
 * @property SigningOrder $order
 * @property RequestStatus $status
 * @property string $source
 * @property string $disk
 * @property string $original_path
 * @property string|null $original_name
 * @property string $original_sha256
 * @property int $page_count
 * @property string|null $signed_path
 * @property string|null $stamped_sha256
 * @property string|null $signed_sha256
 * @property int $remind_every_days
 * @property Carbon|null $last_reminded_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $declined_at
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 * @property Carbon $created_at
 * @property-read Collection<int, Signer> $signers
 * @property-read Collection<int, SigningEvent> $events
 * @property-read Model|null $signable
 * @property-read Model|null $sender
 */
class SigningRequest extends Model
{
    use HasUlids;

    protected $table = 'document_signing_requests';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'order' => SigningOrder::class,
            'status' => RequestStatus::class,
            'page_count' => 'integer',
            'remind_every_days' => 'integer',
            'last_reminded_at' => 'datetime',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
            'declined_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @return array<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function signable(): MorphTo
    {
        return $this->morphTo();
    }

    public function sender(): MorphTo
    {
        return $this->morphTo();
    }

    public function signers(): HasMany
    {
        return $this->hasMany(config('filament-document-signing.models.signer', Signer::class), 'signing_request_id')
            ->orderBy('position')->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(config('filament-document-signing.models.event', SigningEvent::class), 'signing_request_id')
            ->orderBy('created_at')->orderBy('id');
    }

    public function isOpen(): bool
    {
        return $this->status === RequestStatus::Sent && ! $this->isPastExpiry();
    }

    public function isPastExpiry(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Short, human-friendly reference printed on every page and in emails.
     */
    public function reference(): string
    {
        return strtoupper(implode('-', str_split(substr($this->ulid, -12), 4)));
    }

    /**
     * Signers whose turn it is now: every pending signer (parallel), or the first one (in order).
     *
     * @return Collection<int, Signer>
     */
    public function currentSigners(): Collection
    {
        $pending = $this->signers->filter(fn (Signer $s) => $s->status->isPending())->values();

        if ($this->order === SigningOrder::Sequential) {
            return $pending->take(1);
        }

        return $pending;
    }

    public function allSigned(): bool
    {
        return $this->signers->isNotEmpty()
            && $this->signers->every(fn (Signer $s) => $s->status === SignerStatus::Signed);
    }

    public function signedCount(): int
    {
        return $this->signers->where('status', SignerStatus::Signed)->count();
    }
}
