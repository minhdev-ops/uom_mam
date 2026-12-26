<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmail extends BaseVerifyEmail
{
    use Queueable;

    public function toMail($notifiable): MailMessage
    {
        $verifyUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Xác minh email của bạn — Ươm')
            ->greeting('Chào '.$notifiable->name.',')
            ->line('Cảm ơn bạn đã tham gia Ươm.')
            ->line('Bấm nút bên dưới để xác minh email và bắt đầu đăng ý tưởng, bỏ phiếu, phản biện.')
            ->action('Xác minh email', $verifyUrl)
            ->line('Nếu bạn không đăng ký tài khoản này, bỏ qua email này nhé.');
    }
}
