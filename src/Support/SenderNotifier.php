<?php

namespace AmjadIqbal\FilamentDocumentSigning\Support;

use AmjadIqbal\FilamentDocumentSigning\Mail\SigningCompletedMail;
use AmjadIqbal\FilamentDocumentSigning\Mail\SigningDeclinedMail;
use AmjadIqbal\FilamentDocumentSigning\Models\Signer;
use AmjadIqbal\FilamentDocumentSigning\Models\SigningRequest;
use AmjadIqbal\FilamentDocumentSigning\Resources\SigningRequestResource;
use AmjadIqbal\FilamentDocumentSigning\SigningManager;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Tells the user who sent a request what happened: a Filament database notification (the bell)
 * and, for the end states, an email.
 */
class SenderNotifier
{
    public static function signed(SigningRequest $request, Signer $signer): void
    {
        static::database($request, __('filament-document-signing::signing.notifications.signed', ['name' => $signer->name]), 'success');
    }

    public static function declined(SigningRequest $request, Signer $signer): void
    {
        static::database($request, __('filament-document-signing::signing.notifications.declined', ['name' => $signer->name]), 'danger', $signer->decline_reason);
        static::email($request, new SigningDeclinedMail($request, $signer));
    }

    public static function completed(SigningRequest $request): void
    {
        static::database($request, __('filament-document-signing::signing.notifications.completed'), 'success');

        $sender = $request->sender;
        if ($sender && config('filament-document-signing.mail.notify_sender_by_email', true) && filled($sender->getAttribute('email'))) {
            static::email($request, new SigningCompletedMail($request, (string) ($sender->getAttribute('name') ?? ''), null));
        }
    }

    protected static function database(SigningRequest $request, string $title, string $status, ?string $body = null): void
    {
        $sender = $request->sender;

        if (! $sender instanceof Model || ! config('filament-document-signing.database_notifications', true) || ! method_exists($sender, 'notify')) {
            return;
        }

        try {
            if (! Schema::hasTable('notifications')) {
                return;
            }

            $notification = Notification::make()
                ->title($title)
                ->body($body ?? $request->title)
                ->status($status);

            $url = SigningRequestResource::urlFor($request);
            if ($url) {
                $notification->actions([
                    Action::make('view')->label(__('filament-document-signing::signing.notifications.view'))->url($url)->markAsRead(),
                ]);
            }

            $notification->sendToDatabase($sender);
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected static function email(SigningRequest $request, Mailable $mail): void
    {
        $email = $request->sender?->getAttribute('email');

        if (! filled($email) || ! config('filament-document-signing.mail.notify_sender_by_email', true)) {
            return;
        }

        app(SigningManager::class)->mail((string) $email, $mail);
    }
}
