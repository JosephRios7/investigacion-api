<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResearchObservationUpdatedNotification extends Notification
{
    use Queueable;

    protected $researchArticle;
    protected $observation;

    /**
     * @param mixed $researchArticle El proyecto de investigación
     * @param mixed $observation La observación actualizada
     */
    public function __construct($researchArticle, $observation)
    {
        $this->researchArticle = $researchArticle;
        $this->observation = $observation;
    }

    public function via($notifiable)
    {
        // Canal de base de datos; puedes agregar más canales si lo requieres (por ejemplo, broadcast)
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'research_article_id' => $this->researchArticle->id,
            'name_project'        => $this->researchArticle->name_project,
            'observation'         => $this->observation->observation,
            'message'             => 'Se ha actualizado una observación en el proyecto: ' . $this->researchArticle->name_project,
            'created_at'          => now()
        ];
    }
}
