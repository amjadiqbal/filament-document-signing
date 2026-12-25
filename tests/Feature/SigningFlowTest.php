<?php

declare(strict_types=1);

use AmjadIqbal\FilamentDocumentSigning\Enums\EventType;
use AmjadIqbal\FilamentDocumentSigning\Enums\RequestStatus;
use AmjadIqbal\FilamentDocumentSigning\Enums\SignerStatus;
use AmjadIqbal\FilamentDocumentSigning\Enums\SigningOrder;
use AmjadIqbal\FilamentDocumentSigning\Events\SigningRequestCompleted;
use AmjadIqbal\FilamentDocumentSigning\Exceptions\DocumentChanged;
use AmjadIqbal\FilamentDocumentSigning\Exceptions\DocumentNotStampable;
use AmjadIqbal\FilamentDocumentSigning\Mail\SigningClosedMail;
use AmjadIqbal\FilamentDocumentSigning\Mail\SigningCompletedMail;
use AmjadIqbal\FilamentDocumentSigning\Mail\SigningDeclinedMail;
use AmjadIqbal\FilamentDocumentSigning\Mail\SigningInvitationMail;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

beforeEach(function (): void {
    Mail::fake();
    $this->sender = $this->makeUser('Sender');
});

function signAs($test, $signer, ?string $email = null, array $extra = [])
{
    return $test->post($signer->fresh()->signingUrl(), array_merge([
        'signed_name' => $signer->name,
        'email' => $email ?? $signer->email,
        'method' => 'drawn',
        'signature' => $test->signaturePng(),
        'consent' => '1',
    ], $extra));
}

it('stores the original with its hash and emails every signer at once in parallel mode', function (): void {
    $request = $this->sendRequest(sender: $this->sender);

    expect($request->status)->toBe(RequestStatus::Sent)
        ->and($request->signers)->toHaveCount(2)
        ->and($request->page_count)->toBe(1)
        ->and(Storage::disk('local')->exists($request->original_path))->toBeTrue()
        ->and(hash('sha256', Storage::disk('local')->get($request->original_path)))->toBe($request->original_sha256)
        ->and($request->signers->pluck('status')->all())->toBe([SignerStatus::Sent, SignerStatus::Sent]);

    Mail::assertSent(SigningInvitationMail::class, 2);
    expect($request->events()->pluck('type')->all())->toBe([EventType::Created, EventType::Sent, EventType::Sent]);
});

it('emails only the first signer in sequential mode, then the next after they sign', function (): void {
    $request = $this->sendRequest(order: SigningOrder::Sequential, sender: $this->sender);
    [$first, $second] = $request->signers;

    Mail::assertSent(SigningInvitationMail::class, 1);
    Mail::assertSent(SigningInvitationMail::class, fn ($m) => $m->signer->is($first));
    expect($second->fresh()->status)->toBe(SignerStatus::Waiting);

    signAs($this, $second)->assertSessionHasErrors('signature');
    signAs($this, $first)->assertRedirect();

    Mail::assertSent(SigningInvitationMail::class, fn ($m) => $m->signer->is($second));
    expect($second->fresh()->status)->toBe(SignerStatus::Sent);
});

it('completes after the last signature: stamped PDF, certificate, hashes, mails', function (): void {
    Event::fake([SigningRequestCompleted::class]);
    $request = $this->sendRequest(sender: $this->sender);

    foreach ($request->signers as $signer) {
        signAs($this, $signer)->assertRedirect()->assertSessionHasNoErrors();
    }

    $request->refresh();
    $signed = Storage::disk('local')->get($request->signed_path);

    expect($request->status)->toBe(RequestStatus::Completed)
        ->and($request->completed_at)->not->toBeNull()
        ->and($signed)->toStartWith('%PDF-')
        ->and(hash('sha256', $signed))->toBe($request->signed_sha256)
        ->and($request->stamped_sha256)->toHaveLength(64)
        ->and($request->stamped_sha256)->not->toBe($request->original_sha256);

    // Original page + at least one certificate page.
    $pdf = new Fpdi;
    expect($pdf->setSourceFile(StreamReader::createByString($signed)))->toBeGreaterThanOrEqual(2);

    Mail::assertSent(SigningCompletedMail::class, 3); // two signers + the sender
    Mail::assertSent(SigningCompletedMail::class, fn ($m) => count($m->attachments()) === 1);
    Event::assertDispatched(SigningRequestCompleted::class);
    expect($request->events()->where('type', EventType::Completed->value)->exists())->toBeTrue()
        ->and($this->sender->notifications()->count())->toBe(3); // signed, signed, completed
});

it('rejects a signer who types a different email or skips consent', function (): void {
    $request = $this->sendRequest();
    $signer = $request->signers->first();

    signAs($this, $signer, 'someone@example.test')->assertSessionHasErrors('email');
    signAs($this, $signer, null, ['consent' => null])->assertSessionHasErrors('consent');
    signAs($this, $signer, null, ['signature' => 'data:image/png;base64,AAAA'])->assertSessionHasErrors('signature');

    expect($signer->fresh()->status)->not->toBe(SignerStatus::Signed);
});

it('accepts the email in any case and records IP, browser and consent time', function (): void {
    $signer = $this->sendRequest()->signers->first();

    $this->withHeader('User-Agent', 'FixtureBrowser/1.0')
        ->post($signer->signingUrl(), [
            'signed_name' => 'Jane  Q. Fixture', 'email' => ' JANE@EXAMPLE.TEST ', 'method' => 'typed',
            'signature' => $this->signaturePng(), 'consent' => 'on',
        ])->assertSessionHasNoErrors();

    $signer->refresh();
    expect($signer->status)->toBe(SignerStatus::Signed)
        ->and($signer->signed_name)->toBe('Jane Q. Fixture')
        ->and($signer->signature_method)->toBe('typed')
        ->and($signer->ip_address)->toBe('127.0.0.1')
        ->and($signer->user_agent)->toBe('FixtureBrowser/1.0')
        ->and($signer->consented_at)->not->toBeNull()
        ->and(Storage::disk('local')->exists($signer->signature_path))->toBeTrue();
});

it('declines with a reason, closes the request and tells the sender and other signers', function (): void {
    $request = $this->sendRequest(sender: $this->sender);
    [$jane, $john] = $request->signers;

    $this->post(route('document-signing.decline', ['signer' => $jane->ulid, 'key' => $jane->link_key]), ['reason' => 'x'])
        ->assertForbidden(); // unsigned URL

    $declineUrl = URL::temporarySignedRoute('document-signing.decline', now()->addHour(), ['signer' => $jane->ulid, 'key' => $jane->link_key]);
    $this->post($declineUrl, ['reason' => 'no'])->assertSessionHasErrors('reason');
    $this->post($declineUrl, ['reason' => 'The fee is wrong'])->assertRedirect();

    expect($request->fresh()->status)->toBe(RequestStatus::Declined)
        ->and($jane->fresh()->decline_reason)->toBe('The fee is wrong');
    Mail::assertSent(SigningDeclinedMail::class, fn ($m) => $m->hasTo('sender@example.test'));
    Mail::assertSent(SigningClosedMail::class, fn ($m) => $m->hasTo($john->email) && $m->why === 'declined');

    signAs($this, $john)->assertSessionHasErrors('signature');
});

it('voids a request so links stop accepting signatures', function (): void {
    $request = $this->sendRequest(sender: $this->sender);
    app(SigningManager::class)->void($request, 'Sent by mistake', $this->sender);

    expect($request->fresh()->status)->toBe(RequestStatus::Voided);
    Mail::assertSent(SigningClosedMail::class, 2);
    $this->get($request->signers->first()->signingUrl())->assertOk()->assertSee('This request was cancelled');
    signAs($this, $request->signers->first())->assertSessionHasErrors('signature');
});

it('expires overdue requests and sends due reminders from the tick command', function (): void {
    $overdue = $this->sendRequest(expires: 2);
    $remind = $this->sendRequest(remind: 2);
    Mail::fake();

    Carbon::setTestNow(now()->addDays(3));
    $this->artisan('document-signing:tick')->assertSuccessful();

    expect($overdue->fresh()->status)->toBe(RequestStatus::Expired)
        ->and($remind->fresh()->status)->toBe(RequestStatus::Sent)
        ->and($remind->fresh()->last_reminded_at)->not->toBeNull();
    Mail::assertSent(SigningInvitationMail::class, fn ($m) => $m->reminder === true);

    // Not again the next hour.
    Mail::fake();
    Carbon::setTestNow(now()->addHour());
    $this->artisan('document-signing:tick');
    Mail::assertNotSent(SigningInvitationMail::class);
    Carbon::setTestNow();
});

it('closes an overdue request when its link is opened, even before the scheduler runs', function (): void {
    $request = $this->sendRequest(expires: 1);
    $url = $request->signers->first()->signingUrl();

    Carbon::setTestNow(now()->addHours(23));
    $this->get($url)->assertOk()->assertSee('Sign document');
    Carbon::setTestNow(now()->addHours(2));
    $this->get($url)->assertForbidden(); // the signed URL itself expired with the request
    expect(app(SigningManager::class)->tick()['expired'])->toBe(1);
    Carbon::setTestNow();
});

it('refuses a PDF it cannot stamp, and bad signer lists', function (): void {
    expect(fn () => app(SigningManager::class)->send('not a pdf', 'x', [['name' => 'A', 'email' => 'a@example.test']]))
        ->toThrow(DocumentNotStampable::class);

    expect(fn () => app(SigningManager::class)->send($this->pdf(), 'x', [['name' => 'A', 'email' => 'a@example.test'], ['name' => 'B', 'email' => 'A@example.test']]))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => app(SigningManager::class)->send($this->pdf(), 'x', [['name' => '', 'email' => 'nope']]))
        ->toThrow(InvalidArgumentException::class);
});

it('signs a PDF that uses compressed cross-reference streams', function (): void {
    $bytes = file_get_contents(__DIR__.'/../Fixtures/pdf/object-streams.pdf');
    $request = app(SigningManager::class)->send($bytes, 'pdf-lib fixture', [['name' => 'Jane Fixture', 'email' => 'jane@example.test']]);

    expect($request->page_count)->toBe(3);
    signAs($this, $request->signers->first())->assertSessionHasNoErrors();
    expect($request->fresh()->status)->toBe(RequestStatus::Completed);
});

it('refuses to finalize when the stored original was changed', function (): void {
    $request = $this->sendRequest([['name' => 'Jane Fixture', 'email' => 'jane@example.test']]);
    Storage::disk('local')->put($request->original_path, $this->pdf('Tampered'));

    $reported = [];
    app(ExceptionHandler::class)->reportable(function (Throwable $e) use (&$reported): void {
        $reported[] = $e::class;
    });

    signAs($this, $request->signers->first())->assertRedirect()->assertSessionHasNoErrors();

    expect($request->fresh()->status)->toBe(RequestStatus::Sent)
        ->and($request->fresh()->signed_path)->toBeNull()
        ->and($reported)->toContain(DocumentChanged::class);
});

it('records one document-opened event per signer every 30 minutes', function (): void {
    $signer = $this->sendRequest()->signers->first();

    $this->get($signer->documentUrl())->assertOk();
    $this->get($signer->documentUrl())->assertOk();
    $this->get($signer->documentUrl())->assertOk();

    expect($signer->request->events()->where('type', EventType::DocumentOpened->value)->count())->toBe(1);

    $this->travel(31)->minutes();
    $this->get($signer->fresh()->documentUrl())->assertOk();

    expect($signer->request->events()->where('type', EventType::DocumentOpened->value)->count())->toBe(2);
});
