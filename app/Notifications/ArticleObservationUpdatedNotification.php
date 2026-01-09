<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ArticleObservationUpdatedNotification extends Notification
{
    use Queueable;

    protected $article;
    protected $observation;

    public function __construct($article, $observation)
    {
        $this->article = $article;
        $this->observation = $observation;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'article_id'  => $this->article->id,
            'title'       => $this->article->article_title,
            'observation' => $this->observation->observation,
            'message'     => 'Se ha actualizado una observación en el artículo: ' . $this->article->article_title,
            'created_at'  => now()
        ];
    }
}
