<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ArticleValidatedNotification extends Notification
{
    use Queueable;

    protected $article;

    /**
     * Create a new notification instance.
     */
    public function __construct($article)
    {
        $this->article = $article;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable)
    {
        return ['database']; // Puedes agregar 'mail' si quieres enviar por correo también.
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray($notifiable)
    {
        return [
            'message' => "El artículo '{$this->article->title}' ha sido validado. Código de publicación: " . $this->article->publication_code,
            'article_id' => $this->article->id,
            'publication_code' => $this->article->publication_code
        ];
    }
}
