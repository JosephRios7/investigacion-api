<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ArticleCreatedNotification extends Notification
{
    use Queueable;

    protected $article;

    /**
     * Recibe el artículo creado.
     *
     * @param mixed $article El artículo creado.
     */
    public function __construct($article)
    {
        $this->article = $article;
    }

    public function via($notifiable)
    {
        // Canal de base de datos; se puede agregar broadcast si se requiere tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'article_id'    => $this->article->id,
            'article_title' => $this->article->article_title,
            'message'       => 'Se ha creado el artículo: "' . $this->article->article_title . '"',
            'created_at'    => now()
        ];
    }
}
