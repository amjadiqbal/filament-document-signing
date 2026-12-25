<?php

declare(strict_types=1);

namespace AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures;

class ContractPolicy
{
    /** @var array<int> contract ids that may not be sent */
    public static array $denySend = [];

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Contract $contract): bool
    {
        return true;
    }

    public function sendForSignature(User $user, Contract $contract): bool
    {
        return ! in_array($contract->id, static::$denySend, true);
    }
}
