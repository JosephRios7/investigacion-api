<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManuscriptDeletedNotification extends Notification
{
    use Queueable;

    protected $manuscript;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $manuscript El manuscrito que fue marcado como eliminado.
     */
    public function __construct($manuscript)
    {
        $this->manuscript = $manuscript;
    }

    public function via($notifiable)
    {
        // Canal de base de datos (puedes agregar broadcast si se requiere)
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'manuscript_id'    => $this->manuscript->id,
            'manuscript_title' => $this->manuscript->manuscript_title,
            'publication_status' => $this->manuscript->publication_status,
            'message'          => 'El manuscrito "' . $this->manuscript->manuscript_title . '" ha sido marcado como Eliminado.',
            'created_at'       => now(),
        ];
    }
}
