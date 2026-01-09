<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResearchArticleUploadDocNotification extends Notification
{
    use Queueable;

    protected $researchArticle;
    protected $fileName;

    /**
     * @param mixed $researchArticle El proyecto de investigación
     * @param string $fileName El nombre del archivo subido
     */
    public function __construct($researchArticle, $fileName)
    {
        $this->researchArticle = $researchArticle;
        $this->fileName = $fileName;
    }

    public function via($notifiable)
    {
        // Canal de base de datos; se puede agregar broadcast para notificaciones en tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'research_article_id' => $this->researchArticle->id,
            'name_project'        => $this->researchArticle->name_project,
            'file_name'           => $this->fileName,
            'message'             => 'Se ha subido un nuevo documento (' . $this->fileName . ') en el proyecto: ' . $this->researchArticle->name_project,
            'created_at'          => now()
        ];
    }
}
