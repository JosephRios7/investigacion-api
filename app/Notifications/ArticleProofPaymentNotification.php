<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ArticleProofPaymentNotification extends Notification
{
    use Queueable;

    protected $article;

    /**
     * Recibe el artículo actualizado.
     *
     * @param mixed $article El artículo cuyo comprobante de pago ha sido subido.
     */
    public function __construct($article)
    {
        $this->article = $article;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos (agrega 'broadcast' si deseas tiempo real)
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'article_id'         => $this->article->id,
            'article_title'      => $this->article->article_title,
            'publication_status' => $this->article->publication_status,
            'message'            => 'El comprobante de pago ha sido enviado. Artículo "'
                . $this->article->article_title,
            'created_at'         => now()
        ];
    }
}
