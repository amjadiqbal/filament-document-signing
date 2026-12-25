<?php

use AmjadIqbal\FilamentDocumentSigning\Http\SignerController;
use Illuminate\Support\Facades\Route;

Route::middleware((array) config('filament-document-signing.route_middleware', ['web']))
    ->prefix(trim((string) config('filament-document-signing.route_prefix', 'sign'), '/'))
    ->group(function (): void {
        Route::get('assets/signature-font.ttf', [SignerController::class, 'font'])->name('document-signing.font');

        Route::middleware(['signed', 'throttle:document-signing-view'])->group(function (): void {
            Route::get('{signer}/{key}', [SignerController::class, 'show'])->name('document-signing.show');
            Route::get('{signer}/{key}/document', [SignerController::class, 'document'])->name('document-signing.document');
            Route::get('{signer}/{key}/signed', [SignerController::class, 'signed'])->name('document-signing.signed');
        });

        Route::middleware(['signed', 'throttle:document-signing-submit'])->group(function (): void {
            Route::post('{signer}/{key}', [SignerController::class, 'sign'])->name('document-signing.sign');
            Route::post('{signer}/{key}/decline', [SignerController::class, 'decline'])->name('document-signing.decline');
        });
    });
