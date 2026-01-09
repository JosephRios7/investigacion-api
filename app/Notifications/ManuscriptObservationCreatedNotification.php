<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManuscriptObservationCreatedNotification extends Notification
{
    use Queueable;

    protected $manuscript;
    protected $observation;

    public function __construct($manuscript, $observation)
    {
        $this->manuscript = $manuscript;
        $this->observation = $observation;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'manuscript_id' => $this->manuscript->id,
            'title'         => $this->manuscript->manuscript_title,
            'observation'   => $this->observation->observation,
            'message'       => 'Se ha agregado una nueva observación al manuscrito: ' . $this->manuscript->manuscript_title,
            'created_at'    => now()
        ];
    }
}
