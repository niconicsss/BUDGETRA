<?php
namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The 6-digit code a traveler types into Forgot Password to reset their
 * password. Sent by PasswordResetController::sendCode(); only a hash of the
 * code is stored, so this email is the one place the code itself appears.
 */
class PasswordResetCode extends Notification
{
    public const EXPIRES_MINUTES = 15;

    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Budgetra password reset code')
            ->greeting('Reset your password')
            ->line('Use this code to reset your Budgetra password:')
            ->line(new \Illuminate\Support\HtmlString(
                '<p style="font-size:32px;font-weight:700;letter-spacing:8px;text-align:center;margin:18px 0;">'
                . e($this->code) . '</p>'
            ))
            ->line('It expires in ' . self::EXPIRES_MINUTES . ' minutes.')
            ->line("If you didn't ask to reset your password, you can ignore this email. Your password stays the same.");
    }
}
