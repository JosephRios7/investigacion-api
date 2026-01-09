<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManuscriptCertificateNotification extends Notification
{
    use Queueable;

    protected $certificate;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $certificate El certificado creado o actualizado.
     */
    public function __construct($certificate)
    {
        $this->certificate = $certificate;
    }

    public function via($notifiable)
    {
        // Se usa el canal de base de datos
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        // Se intenta obtener el título del manuscrito a través de la relación 'manuscript'
        $manuscriptTitle = $this->certificate->manuscript ? $this->certificate->manuscript->manuscript_title : 'Manuscrito desconocido';

        return [
            'manuscript_id'  => $this->certificate->manuscript_id,
            'manuscript_title' => $manuscriptTitle,
            'invoice_number' => $this->certificate->invoice_number,
            'file_name'      => $this->certificate->file_name,
            'issue_date'     => $this->certificate->issue_date,
            'message'        => 'Se ha guardado el certificado (factura ' . $this->certificate->invoice_number . ') para tu manuscrito "' . $manuscriptTitle . '".',
            'created_at'     => now()
        ];
    }
}
