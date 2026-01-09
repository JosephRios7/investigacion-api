<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ArticleStatusUpdatedNotification extends Notification
{
    use Queueable;

    protected $article;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $article El artículo actualizado.
     */
    public function __construct($article)
    {
        $this->article = $article;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos; puedes agregar broadcast para tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'article_id'         => $this->article->id,
            'article_title'      => $this->article->article_title,
            'publication_status' => $this->article->publication_status,
            'message'            => 'El artículo "' . $this->article->article_title . '" ha sido actualizado. Su estado de publicación es: ' . $this->article->publication_status,
            'created_at'         => now()
        ];
    }
}
