<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManuscriptUpdatedNotification extends Notification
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
        // Canal de base de datos; se puede agregar 'broadcast' para tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'manuscript_id'    => $this->manuscript->id,
            'manuscript_title' => $this->manuscript->manuscript_title,
            // Si tienes un campo publication_status en Manuscript, podrías incluirlo:
            'publication_status' => $this->manuscript->publication_status ?? 'no_publicado',
            'message'          => 'El manuscrito "' . $this->manuscript->manuscript_title . '" ha sido actualizado.',
            'created_at'       => now()
        ];
    }
}
