<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManuscriptQualificationUpdatedNotification extends Notification
{
    use Queueable;

    protected $manuscript;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $manuscript El manuscrito con la nueva calificación y observación.
     */
    public function __construct($manuscript)
    {
        $this->manuscript = $manuscript;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos; se puede agregar 'broadcast' para tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $observationText = $this->manuscript->observation ? ' Observación: ' . $this->manuscript->observation : '';

        return [
            'manuscript_id'       => $this->manuscript->id,
            'manuscript_title'    => $this->manuscript->manuscript_title,
            'qualification'       => $this->manuscript->qualification,
            'observation'         => $this->manuscript->observation,
            'message'             => 'El manuscrito "' . $this->manuscript->manuscript_title . '" ha sido calificado con ' . $this->manuscript->qualification . '. ' . $observationText,
            'created_at'          => now()
        ];
    }
}
