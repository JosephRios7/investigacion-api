<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManuscriptProofPaymentNotification extends Notification
{
    use Queueable;

    protected $manuscript;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $manuscript El manuscrito actualizado tras recibir el comprobante de pago.
     */
    public function __construct($manuscript)
    {
        $this->manuscript = $manuscript;
    }

    public function via($notifiable)
    {
        // Se utiliza el canal de base de datos (agrega 'broadcast' si se requiere notificaciones en tiempo real)
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'manuscript_id'       => $this->manuscript->id,
            'manuscript_title'    => $this->manuscript->manuscript_title,
            'publication_status'  => $this->manuscript->publication_status,
            'message'             => 'El comprobante de pago ha sido enviado. Manuscrito "' . $this->manuscript->manuscript_title,
            'created_at'          => now()
        ];
    }
}
