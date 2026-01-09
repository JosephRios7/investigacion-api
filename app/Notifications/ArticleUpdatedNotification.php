<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ArticleUpdatedNotification extends Notification
{
    use Queueable;

    protected $article;

    /**
     * Recibe el artículo actualizado.
     *
     * @param mixed $article El artículo actualizado.
     */
    public function __construct($article)
    {
        $this->article = $article;
    }

    public function via($notifiable)
    {
        // Se usará el canal de base de datos (puedes agregar 'broadcast' para tiempo real)
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'article_id'    => $this->article->id,
            'article_title' => $this->article->article_title,
            'message'       => 'El artículo "' . $this->article->article_title . '" ha sido actualizado.',
            'created_at'    => now()
        ];
    }
}
