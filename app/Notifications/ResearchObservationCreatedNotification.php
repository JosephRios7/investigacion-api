<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResearchObservationCreatedNotification extends Notification
{
    use Queueable;

    protected $researchArticle;
    protected $observation;

    /**
     * @param  mixed  $researchArticle  El proyecto de investigación
     * @param  mixed  $observation      La observación creada
     */
    public function __construct($researchArticle, $observation)
    {
        $this->researchArticle = $researchArticle;
        $this->observation = $observation;
    }

    public function via($notifiable)
    {
        // Canal de base de datos (puedes agregar broadcast si necesitas notificaciones en tiempo real)
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'research_article_id' => $this->researchArticle->id,
            'name_project'        => $this->researchArticle->name_project,
            'observation'         => $this->observation->observation,
            'message'             => 'Se ha agregado una nueva observación en el proyecto: ' . $this->researchArticle->name_project,
            'created_at'          => now()
        ];
    }
}
