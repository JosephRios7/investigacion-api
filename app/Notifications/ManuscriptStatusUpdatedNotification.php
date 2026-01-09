<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManuscriptStatusUpdatedNotification extends Notification
{
    use Queueable;

    protected $manuscript;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $manuscript El manuscrito actualizado.
     */
    public function __construct($manuscript)
    {
        $this->manuscript = $manuscript;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos; puedes agregar 'broadcast' para notificaciones en tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'manuscript_id'       => $this->manuscript->id,
            'manuscript_title'    => $this->manuscript->manuscript_title,
            'publication_status'  => $this->manuscript->publication_status,
            'message'             => 'El manuscrito "' . $this->manuscript->manuscript_title . '" ha cambiado su estado de: ' . $this->manuscript->publication_status,
            'created_at'          => now(),
        ];
    }
}
