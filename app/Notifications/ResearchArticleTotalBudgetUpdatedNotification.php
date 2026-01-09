<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResearchArticleTotalBudgetUpdatedNotification extends Notification
{
    use Queueable;

    protected $researchArticle;

    public function __construct($researchArticle)
    {
        $this->researchArticle = $researchArticle;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos; se pueden agregar otros canales si se requiere
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'research_article_id' => $this->researchArticle->id,
            'name_project'        => $this->researchArticle->name_project,
            'total_budget'        => $this->researchArticle->total_budget,
            'message'             => 'El presupuesto total del proyecto ' . $this->researchArticle->name_project . ' se ha actualizado a ' . $this->researchArticle->total_budget,
            'created_at'          => now()
        ];
    }
}
