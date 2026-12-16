<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerPasswordReset extends Notification
{
    public function __construct(private readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $baseUrl = rtrim((string) config('diran.frontend_url', 'http://localhost:3000'), '/');
        $resetUrl = $baseUrl.'/account.html?token='.rawurlencode($this->token)
            .'&email='.rawurlencode($notifiable->getEmailForPasswordReset());

        return (new MailMessage)
            ->subject('Reset your Diran Naturals password')
            ->greeting('Reset your Diran Naturals password')
            ->line('This link expires in one hour.')
            ->action('Reset password', $resetUrl)
            ->line('If you did not request this password reset, you can ignore this email.');
    }
}
