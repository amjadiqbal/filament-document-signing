<?php

namespace AmjadIqbal\FilamentDocumentSigning;

use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource;
use Filament\Contracts\Plugin;
use Filament\Panel;
use UnitEnum;

class DocumentSigningPlugin implements Plugin
{
    public const ID = 'document-signing';

    protected bool $resource = true;

    protected string|UnitEnum|null $navigationGroup = null;

    protected ?int $navigationSort = null;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return static::ID;
    }

    /**
     * Register the "Signing requests" resource in this panel. On by default.
     */
    public function resource(bool $condition = true): static
    {
        $this->resource = $condition;

        return $this;
    }

    public function hasResource(): bool
    {
        return $this->resource;
    }

    public function navigationGroup(string|UnitEnum|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): string|UnitEnum|null
    {
        return $this->navigationGroup;
    }

    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }

    public function register(Panel $panel): void
    {
        if ($this->resource) {
            $panel->resources([SigningRequestResource::class]);
        }
    }

    public function boot(Panel $panel): void {}
}
