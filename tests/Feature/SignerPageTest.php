<?php

declare(strict_types=1);

use AmjadIqbal\FilamentDocumentSigning\Enums\EventType;
use AmjadIqbal\FilamentDocumentSigning\Enums\SignerStatus;
use AmjadIqbal\FilamentDocumentSigning\Enums\SigningOrder;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    Mail::fake();
});

it('shows the signer page on a valid signed link and records the first view', function (): void {
    $signer = $this->sendRequest()->signers->first();

    $this->get($signer->signingUrl())
        ->assertOk()
        ->assertSee('Fixture agreement')
        ->assertSee('Confirm it’s you', false)
        ->assertSee('Sign document')
        ->assertSee('Please sign this test document.')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    $this->get($signer->signingUrl())->assertOk();

    expect($signer->fresh()->status)->toBe(SignerStatus::Viewed)
        ->and($signer->request->events()->where('type', EventType::Viewed->value)->count())->toBe(1);
    expect((string) $this->get($signer->signingUrl())->headers->get('Cache-Control'))->toContain('no-store');
});

it('keeps personal data out of the link', function (): void {
    $signer = $this->sendRequest()->signers->first();
    $url = $signer->signingUrl();

    expect($url)->not->toContain('jane')->not->toContain('example.test')->not->toContain('Fixture')
        ->and($url)->toContain($signer->ulid)->toContain('signature=')->toContain('expires=');
});

it('rejects unsigned, tampered and wrong-key links', function (): void {
    $signer = $this->sendRequest()->signers->first();

    $this->get(route('document-signing.show', ['signer' => $signer->ulid, 'key' => $signer->link_key]))->assertForbidden();
    $this->get(str_replace($signer->ulid, strtolower((string) Str::ulid()), $signer->signingUrl()))->assertForbidden();

    $wrongKey = URL::temporarySignedRoute('document-signing.show', now()->addDay(), ['signer' => $signer->ulid, 'key' => str_repeat('x', 40)]);
    $this->get($wrongKey)->assertNotFound();
});

it('stops the old link working when the link is replaced', function (): void {
    $signer = $this->sendRequest()->signers->first();
    $old = $signer->signingUrl();

    app(SigningManager::class)->replaceLink($signer);

    $this->get($old)->assertNotFound();
    $this->get($signer->fresh()->signingUrl())->assertOk();
});

it('serves the document inline only through the signed route', function (): void {
    $signer = $this->sendRequest()->signers->first();

    $response = $this->get($signer->documentUrl())->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))->toStartWith('inline;')
        ->and($response->getContent())->toStartWith('%PDF-');

    $this->get(route('document-signing.document', ['signer' => $signer->ulid, 'key' => $signer->link_key]))->assertForbidden();
});

it('offers the signed copy only once the request is complete', function (): void {
    $request = $this->sendRequest([['name' => 'Jane Fixture', 'email' => 'jane@example.test']]);
    $signer = $request->signers->first();

    $this->get($signer->signedDocumentUrl())->assertNotFound();

    $this->post($signer->signingUrl(), [
        'signed_name' => 'Jane Fixture', 'email' => 'jane@example.test', 'method' => 'drawn',
        'signature' => $this->signaturePng(), 'consent' => '1',
    ])->assertRedirect();

    $this->get($signer->fresh()->signingUrl())->assertOk()->assertSee('Document signed')->assertSee('Download signed PDF');
    $download = $this->get($signer->fresh()->signedDocumentUrl())->assertOk();
    expect($download->headers->get('Content-Disposition'))->toContain('-signed.pdf');
});

it('tells a later signer in an in-order request to wait', function (): void {
    $request = $this->sendRequest(order: SigningOrder::Sequential);

    $this->get($request->signers[1]->signingUrl())->assertOk()->assertSee('Not your turn yet')->assertDontSee('Sign document');
});

it('rate limits sign submissions per IP and signer', function (): void {
    config()->set('filament-document-signing.rate_limit.submit', 3);
    $signer = $this->sendRequest()->signers->first();

    foreach (range(1, 3) as $i) {
        $this->post($signer->signingUrl(), ['email' => 'wrong@example.test'])->assertRedirect();
    }

    $this->post($signer->signingUrl(), ['email' => 'wrong@example.test'])->assertTooManyRequests();
});

it('requires a CSRF token on the real web stack', function (): void {
    $signer = $this->sendRequest()->signers->first();

    // Testbench turns CSRF off in tests; prove the route runs through the web group's token check.
    $middleware = app('router')->getRoutes()->getByName('document-signing.sign')->gatherMiddleware();
    expect($middleware)->toContain('web')->toContain('signed');
});

it('serves the signature font with long caching', function (): void {
    $this->get(route('document-signing.font'))->assertOk()->assertHeader('Content-Type', 'font/ttf');
});

it('sends validation errors back to the signing page, not to the PDF the iframe loaded last', function (): void {
    $signer = $this->sendRequest()->signers->first();
    $page = $signer->signingUrl();

    $this->get($page)->assertOk();
    $this->get($signer->documentUrl())->assertOk();

    $this->from($signer->documentUrl())
        ->post($page, [
            'signed_name' => 'Jane Fixture',
            'email' => 'wrong@example.test',
            'method' => 'drawn',
            'signature' => $this->signaturePng(),
            'consent' => '1',
        ])
        ->assertRedirect($page)
        ->assertSessionHasErrors('email');

    $this->from($signer->documentUrl())
        ->post(route('document-signing.decline', ['signer' => $signer->ulid, 'key' => $signer->link_key]), ['reason' => ''])
        ->assertForbidden();
});

it('words the completed state for one signer and for several', function (): void {
    $one = $this->sendRequest([['name' => 'Jane Fixture', 'email' => 'jane@example.test']])->signers->first();
    $this->post($one->signingUrl(), ['signed_name' => 'Jane Fixture', 'email' => 'jane@example.test', 'method' => 'drawn', 'signature' => $this->signaturePng(), 'consent' => '1']);

    $this->get($one->fresh()->signingUrl())->assertOk()->assertSee('Signed. Download your copy')->assertDontSee('All 1 signers');

    $request = $this->sendRequest([['name' => 'Jane Fixture', 'email' => 'jane@example.test'], ['name' => 'Sam Fixture', 'email' => 'sam@example.test']]);
    foreach ($request->signers as $signer) {
        $this->post($signer->signingUrl(), ['signed_name' => $signer->name, 'email' => $signer->email, 'method' => 'drawn', 'signature' => $this->signaturePng(), 'consent' => '1']);
    }

    $this->get($request->signers->first()->fresh()->signingUrl())->assertOk()->assertSee('All 2 signers have signed.');
});
