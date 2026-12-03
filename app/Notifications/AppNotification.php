<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * An entry in the bell of the web interface: a title, a line, a tone and a link.
 */
class AppNotification extends Notification
{
    use Queueable;

    /**
     * @param  'success'|'danger'|'warning'|'info'|'neutral'  $tone
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $body = null,
        public readonly string $tone = 'info',
        public readonly ?string $url = null,
        public readonly ?string $action = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'format' => 'hackly',
            'title' => $this->title,
            'body' => $this->body,
            'tone' => $this->tone,
            'url' => $this->url,
            'action' => $this->action,
        ];
    }
}
