<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResearchArticleAdvanceUpdatedNotification extends Notification
{
    use Queueable;

    protected $researchArticle;

    public function __construct($researchArticle)
    {
        $this->researchArticle = $researchArticle;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos, pero puedes agregar otros canales como broadcast si lo requieres
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'research_article_id' => $this->researchArticle->id,
            'name_project'        => $this->researchArticle->name_project,
            'advance'             => $this->researchArticle->advance,
            'message'             => 'El avance del proyecto "' . $this->researchArticle->name_project . '" se actualizó a ' . $this->researchArticle->advance . '%.',
            'created_at'          => now()
        ];
    }
}
