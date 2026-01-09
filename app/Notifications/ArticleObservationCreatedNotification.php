<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ArticleObservationCreatedNotification extends Notification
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
            'message'     => 'Se ha agregado una nueva observación al artículo: ' . $this->article->article_title,
            'created_at'  => now()
        ];
    }
}
