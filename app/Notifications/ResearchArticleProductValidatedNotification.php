<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ResearchArticleProductValidatedNotification extends Notification
{
    use Queueable;

    protected $product;
    protected $researchArticle;

    public function __construct($product, $researchArticle)
    {
        $this->product = $product;
        $this->researchArticle = $researchArticle;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos; se pueden agregar más canales si es necesario
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'product_id'           => $this->product->id,
            'research_article_id'  => $this->researchArticle->id,
            'message'              => 'El producto "' . $this->product->name . '" del proyecto "' . $this->researchArticle->name_project . '" ha sido validado.',
            'created_at'           => now(),
        ];
    }
}
