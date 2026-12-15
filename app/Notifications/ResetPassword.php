<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** The password reset email, in the user's language. */
class ResetPassword extends BaseResetPassword
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.reset.subject'))
            ->greeting(__('mail.reset.greeting'))
            ->line(__('mail.reset.why'))
            ->action(__('mail.reset.action'), $url)
            ->line(__('mail.reset.expires', ['count' => config('auth.passwords.users.expire')]))
            ->line(__('mail.reset.ignore'))
            ->salutation(config('app.name'));
    }
}
