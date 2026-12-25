<?php

namespace AmjadIqbal\FilamentDocumentSigning;

use AmjadIqbal\FilamentDocumentSigning\Commands\TickCommand;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class DocumentSigningServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-document-signing')
            ->hasConfigFile()
            ->hasViews('filament-document-signing')
            ->hasTranslations()
            ->hasRoute('web')
            ->hasMigration('create_document_signing_tables')
            ->hasCommand(TickCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(SigningManager::class);
    }

    public function packageBooted(): void
    {
        RateLimiter::for('document-signing-view', fn (Request $request) => Limit::perMinute((int) config('filament-document-signing.rate_limit.view', 60))
            ->by('ds-view|'.$request->ip()));

        RateLimiter::for('document-signing-submit', fn (Request $request) => Limit::perMinute((int) config('filament-document-signing.rate_limit.submit', 10))
            ->by('ds-submit|'.$request->ip().'|'.$request->route('signer')));

        $model = config('filament-document-signing.models.request', SigningRequest::class);
        $policy = config('filament-document-signing.policy');

        if ($policy && Gate::getPolicyFor($model) === null) {
            Gate::policy($model, $policy);
        }

        if (config('filament-document-signing.schedule', true)) {
            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $schedule->command('document-signing:tick')->hourly()->withoutOverlapping();
            });
        }
    }
}
