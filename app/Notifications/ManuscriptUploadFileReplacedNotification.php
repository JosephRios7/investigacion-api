<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManuscriptUploadFileReplacedNotification extends Notification
{
    use Queueable;

    protected $manuscript;
    protected $fileName;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $manuscript El manuscrito al que pertenece el archivo reemplazado.
     * @param string $fileName El nombre del nuevo archivo.
     */
    public function __construct($manuscript, $fileName)
    {
        $this->manuscript = $manuscript;
        $this->fileName = $fileName;
    }

    public function via($notifiable)
    {
        // Se utiliza el canal de base de datos; agrega 'broadcast' si deseas notificaciones en tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'manuscript_id'    => $this->manuscript->id,
            'manuscript_title' => $this->manuscript->manuscript_title,
            'file_name'        => $this->fileName,
            'message'          => 'Un archivo del manuscrito "' . $this->manuscript->manuscript_title . '" ha sido reemplazado por "' . $this->fileName . '".',
            'created_at'       => now(),
        ];
    }
}
