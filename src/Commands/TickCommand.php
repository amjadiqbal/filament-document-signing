<?php

namespace AmjadIqbal\FilamentDocumentSigning\Commands;

use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use Illuminate\Console\Command;

class TickCommand extends Command
{
    protected $signature = 'document-signing:tick';

    protected $description = 'Expire overdue signing requests and send due reminders';

    public function handle(SigningManager $manager): int
    {
        $result = $manager->tick();
        $this->info("Expired {$result['expired']} request(s), reminded {$result['reminded']} signer(s).");

        return self::SUCCESS;
    }
}
