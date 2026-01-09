<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResearchArticleUpdatedNotification extends Notification
{
    use Queueable;

    protected $researchArticle;

    public function __construct($researchArticle)
    {
        $this->researchArticle = $researchArticle;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos; puedes agregar broadcast si deseas notificaciones en tiempo real
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'research_article_id' => $this->researchArticle->id,
            'name_project'        => $this->researchArticle->name_project,
            'message'             => 'Se ha actualizado la investigación: ' . $this->researchArticle->name_project,
            'created_at'          => now()
        ];
    }
}
