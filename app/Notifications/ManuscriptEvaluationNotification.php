<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ManuscriptEvaluationNotification extends Notification
{
    use Queueable;

    protected $evaluation;
    protected $manuscript;

    public function __construct($evaluation, $manuscript)
    {
        $this->evaluation = $evaluation;
        $this->manuscript = $manuscript;
    }

    public function via($notifiable)
    {
        // Usamos el canal de base de datos
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'evaluation_id'    => $this->evaluation->id,
            'manuscript_title' => $this->manuscript->manuscript_title,
            'evaluation_date'  => $this->evaluation->evaluation_date,
            'verdict'          => $this->evaluation->verdict,
            'message'          => 'La evaluación del manuscrito "' . $this->manuscript->manuscript_title . '" ha sido realizada.',
            'created_at'       => now()
        ];
    }
}
