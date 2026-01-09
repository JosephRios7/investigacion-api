<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ArticleDeletedNotification extends Notification
{
    use Queueable;

    protected $article;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $article El artículo que ha sido marcado como eliminado.
     */
    public function __construct($article)
    {
        $this->article = $article;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos; se puede agregar 'broadcast' si se requiere notificaciones en tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'article_id'    => $this->article->id,
            'article_title' => $this->article->article_title,
            'message'       => 'El artículo "' . $this->article->article_title . '" ha sido marcado como Eliminado.',
            'created_at'    => now(),
        ];
    }
}
