<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResearchArticleClosingNotification extends Notification
{
    use Queueable;

    protected $researchArticle;

    public function __construct($researchArticle)
    {
        $this->researchArticle = $researchArticle;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos; puedes agregar 'broadcast' si deseas notificaciones en tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $status='Ejecución';
        if ($this->researchArticle->status == 'F'){
            $status = 'Finalizado';
        }
        return [
            'research_article_id' => $this->researchArticle->id,
            'name_project'        => $this->researchArticle->name_project,
            'status'              => $this->researchArticle->status,
            'message'             => 'El proyecto "' . $this->researchArticle->name_project . '" ha pasado a estado de: ' . $status,
            'created_at'          => now()
        ];
    }
}
