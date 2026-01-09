<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ArticleCertificateNotification extends Notification
{
    use Queueable;

    protected $certificate;

    /**
     * Recibe el certificado creado o actualizado.
     *
     * @param mixed $certificate
     */
    public function __construct($certificate)
    {
        $this->certificate = $certificate;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos; como solo se notifica al usuario, no se requiere broadcast
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $articleTitle = $this->certificate->article ? $this->certificate->article->article_title : 'Artículo desconocido';
        return [
            'article_id'     => $this->certificate->article_id,
            'invoice_number' => $this->certificate->invoice_number,
            'file_name'      => $this->certificate->file_name,
            'issue_date'     => $this->certificate->issue_date,
            'message'        => 'Se ha guardado el certificado (factura ' . $this->certificate->invoice_number . ') para tu artículo "' . $articleTitle . '".',
            'created_at'     => now()
        ];
    }
}
