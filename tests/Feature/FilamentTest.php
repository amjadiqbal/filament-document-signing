<?php

declare(strict_types=1);

use AmjadIqbal\FilamentDocumentSigning\Enums\EventType;
use AmjadIqbal\FilamentDocumentSigning\Enums\RequestStatus;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\Pages\ListSigningRequests;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\Pages\ViewSigningRequest;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\RelationManagers\EventsRelationManager;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource\RelationManagers\SignersRelationManager;
use AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures\ContractPolicy;
use AmjadIqbal\FilamentDocumentSigning\Tests\Fixtures\ListContracts;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Mail::fake();
    $this->user = $this->makeUser();
    $this->actingAs($this->user);
});

it('sends a record as a PDF from a table row, with default signers and title', function (): void {
    $contract = $this->makeContract(['number' => 'C-7']);

    livewire(ListContracts::class)
        ->mountAction(TestAction::make('sendForSignature')->table($contract))
        ->assertSchemaStateSet(['title' => 'Contract C-7'])
        ->callMountedAction()
        ->assertHasNoErrors()
        ->assertNotified('Sent for signature');

    $request = SigningRequest::query()->sole();
    expect($request->signable->is($contract))->toBeTrue()
        ->and($request->sender->is($this->user))->toBeTrue()
        ->and($request->source)->toBe('record')
        ->and($request->signers->first()->email)->toBe('jane@example.test')
        ->and($contract->latestSigningRequest->is($request))->toBeTrue();

    livewire(ListContracts::class)->assertTableColumnStateSet('signature_status', RequestStatus::Sent, $contract);
});

it('sends an uploaded PDF instead of the record', function (): void {
    $contract = $this->makeContract();
    $file = UploadedFile::fake()->createWithContent('agreement.pdf', $this->pdf('Uploaded'));

    livewire(ListContracts::class)
        ->callAction(TestAction::make('sendForSignature')->table($contract), data: [
            'source' => 'upload',
            'file' => $file,
            'title' => 'Uploaded agreement',
            'signers' => [['name' => 'Ana Fixture', 'email' => 'ana@example.test'], ['name' => 'Bo Fixture', 'email' => 'bo@example.test']],
            'order' => 'sequential',
        ])
        ->assertHasNoFormErrors();

    $request = SigningRequest::query()->sole();
    expect($request->source)->toBe('upload')
        ->and($request->original_name)->toBe('agreement.pdf')
        ->and($request->signers)->toHaveCount(2)
        ->and($request->order->value)->toBe('sequential');
});

it('validates signers in the send form', function (): void {
    $contract = $this->makeContract();

    livewire(ListContracts::class)
        ->callAction(TestAction::make('sendForSignature')->table($contract), data: [
            'signers' => [['name' => 'Ana', 'email' => 'not-an-email']],
        ])
        ->assertHasFormErrors();

    expect(SigningRequest::query()->count())->toBe(0);
});

it('hides the send action when the record policy denies sendForSignature', function (): void {
    $contract = $this->makeContract();
    ContractPolicy::$denySend = [$contract->id];

    livewire(ListContracts::class)->assertActionHidden(TestAction::make('sendForSignature')->table($contract));
});

it('lists requests and opens the view page with signers and timeline', function (): void {
    $request = $this->sendRequest(sender: $this->user);

    livewire(ListSigningRequests::class)->assertCanSeeTableRecords([$request]);
    livewire(ViewSigningRequest::class, ['record' => $request->getRouteKey()])->assertOk()->assertSee('Fixture agreement');
    livewire(SignersRelationManager::class, ['ownerRecord' => $request, 'pageClass' => ViewSigningRequest::class])
        ->assertCanSeeTableRecords($request->signers);
    livewire(EventsRelationManager::class, ['ownerRecord' => $request, 'pageClass' => ViewSigningRequest::class])
        ->assertCanSeeTableRecords($request->events);

    expect(SigningRequestResource::urlFor($request))->toContain('/admin/signing-requests/');
});

it('voids and reminds from the view page', function (): void {
    $request = $this->sendRequest(sender: $this->user);

    livewire(ViewSigningRequest::class, ['record' => $request->getRouteKey()])
        ->callAction('remindSigners')
        ->assertNotified('Reminder sent to 2 signer(s)')
        ->callAction('voidSigningRequest', data: ['reason' => 'Wrong version'])
        ->assertNotified('Request voided');

    expect($request->fresh()->status)->toBe(RequestStatus::Voided)
        ->and($request->fresh()->void_reason)->toBe('Wrong version');
});

it('shows a signer link to copy and logs it', function (): void {
    $request = $this->sendRequest(sender: $this->user);
    $signer = $request->signers->first();

    livewire(SignersRelationManager::class, ['ownerRecord' => $request, 'pageClass' => ViewSigningRequest::class])
        ->mountAction(TestAction::make('copySigningLink')->table($signer))
        ->assertSchemaStateSet(fn (array $state) => expect($state['link'])->toContain($signer->ulid)->toContain('signature=') && true);

    expect($request->events()->where('type', EventType::LinkCopied->value)->count())->toBe(1);
});

it('verifies an uploaded PDF against the signed copies', function (): void {
    $request = $this->sendRequest([['name' => 'Jane Fixture', 'email' => 'jane@example.test']], sender: $this->user);
    $signer = $request->signers->first();
    $this->post($signer->signingUrl(), ['signed_name' => 'Jane Fixture', 'email' => 'jane@example.test', 'method' => 'drawn', 'signature' => $this->signaturePng(), 'consent' => '1']);
    $signed = Storage::disk('local')->get($request->fresh()->signed_path);

    livewire(ListSigningRequests::class)
        ->callAction('verifySignedPdf', data: ['file' => UploadedFile::fake()->createWithContent('check.pdf', $signed)])
        ->assertNotified('Match: this is the signed PDF of “Fixture agreement”');

    livewire(ListSigningRequests::class)
        ->callAction('verifySignedPdf', data: ['file' => UploadedFile::fake()->createWithContent('other.pdf', $this->pdf('Other'))])
        ->assertNotified('No match: this file is not a signed PDF from this app, or it was changed');
});
