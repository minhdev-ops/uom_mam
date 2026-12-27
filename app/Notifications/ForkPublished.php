<?php

namespace App\Notifications;

use App\Models\Idea;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ForkPublished extends Notification
{
    use Queueable;

    public function __construct(public readonly Idea $child, public readonly User $actor) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Ý tưởng của bạn vừa được phát triển tiếp')
            ->greeting('Chào '.$notifiable->name.',')
            ->line(($this->child->is_anonymous ? 'Một người dùng ẩn danh' : $this->actor->name).' vừa Fork ý tưởng của bạn thành phiên bản mới.')
            ->line('Tiêu đề: '.$this->child->title)
            ->action('Xem bản Fork', $this->child->url())
            ->line('Nếu không muốn nhận email này, bạn có thể tắt thông báo trong trang cá nhân.');
    }
}
