<?php

declare(strict_types=1);

namespace AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures;

use AmjadIqbal\FilamentDocumentSigning\DocumentSigningPlugin;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->databaseNotifications()
            ->resources([ContractResource::class])
            ->plugin(DocumentSigningPlugin::make()->navigationGroup('Documents'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
            ]);
    }
}
