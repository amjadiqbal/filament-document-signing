<?php

declare(strict_types=1);

namespace AmjadIqbal\FilamentDocumentSigning\Tests;

use AmjadIqbal\FilamentDocumentSigning\DocumentSigningServiceProvider;
use AmjadIqbal\FilamentDocumentSigning\Enums\SigningOrder;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures\AdminPanelProvider;
use AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures\Contract;
use AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures\ContractPolicy;
use AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures\User;
use AmjadIqbal\FilamentRecordPdf\FilamentRecordPdfServiceProvider;
use AmjadIqbal\FilamentRecordPdf\RecordPdf;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Kirschbaum\PowerJoins\PowerJoinsServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;
use Spatie\LaravelPdf\PdfServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        ContractPolicy::$denySend = [];
        Gate::policy(Contract::class, ContractPolicy::class);
        $this->app['view']->addLocation(__DIR__.'/Fixtures/views');
    }

    protected function getPackageProviders($app): array
    {
        $providers = [
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            PowerJoinsServiceProvider::class,
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            'Filament\\QueryBuilder\\QueryBuilderServiceProvider',
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            PdfServiceProvider::class,
            FilamentRecordPdfServiceProvider::class,
            DocumentSigningServiceProvider::class,
            AdminPanelProvider::class,
        ];

        return array_values(array_filter($providers, 'class_exists'));
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('app.url', 'http://localhost');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('queue.default', 'sync');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('session.driver', 'array');
        $app['config']->set('mail.default', 'array');
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('filesystems.disks.local', ['driver' => 'local', 'root' => sys_get_temp_dir().'/document-signing-tests-'.getmypid()]);
        $app['config']->set('laravel-pdf.driver', 'browsershot');
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->string('number');
            $table->string('client');
            $table->string('client_email');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        (include __DIR__.'/../database/migrations/create_document_signing_tables.php.stub')->up();
    }

    protected function makeUser(string $name = 'Admin'): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => strtolower($name).'@example.test',
            'password' => 'not-a-real-password',
        ]);
    }

    protected function makeContract(array $attributes = []): Contract
    {
        static $n = 100;
        $n++;

        return Contract::query()->create(array_merge([
            'number' => "C-{$n}",
            'client' => 'Jane Fixture',
            'client_email' => 'jane@example.test',
        ], $attributes));
    }

    protected function pdf(string $text = 'Fixture document'): string
    {
        return RecordPdf::render('<h1>'.e($text).'</h1><p>Test fixture, not a real agreement.</p>');
    }

    /**
     * @param  array<int, array{name: string, email: string}>|null  $signers
     */
    protected function sendRequest(?array $signers = null, SigningOrder $order = SigningOrder::Parallel, ?User $sender = null, int $expires = 14, int $remind = 0): SigningRequest
    {
        return app(SigningManager::class)->send(
            pdf: $this->pdf(),
            title: 'Fixture agreement',
            signers: $signers ?? [['name' => 'Jane Fixture', 'email' => 'jane@example.test'], ['name' => 'John Fixture', 'email' => 'john@example.test']],
            order: $order,
            message: 'Please sign this test document.',
            expiresInDays: $expires,
            remindEveryDays: $remind,
            sender: $sender,
        );
    }

    /**
     * A valid drawn signature as the signer page would post it.
     */
    public function signaturePng(): string
    {
        $img = imagecreatetruecolor(300, 100);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagesetthickness($img, 3);
        imageline($img, 20, 70, 280, 30, imagecolorallocate($img, 30, 47, 107));
        ob_start();
        imagepng($img);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }
}
