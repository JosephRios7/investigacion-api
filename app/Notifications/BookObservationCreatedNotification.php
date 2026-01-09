<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookObservationCreatedNotification extends Notification
{
    use Queueable;

    protected $book;
    protected $observation;

    public function __construct($book, $observation)
    {
        $this->book = $book;
        $this->observation = $observation;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'book_id'     => $this->book->id,
            'title'       => $this->book->book_title,
            'observation' => $this->observation->observation,
            'message'     => 'Se ha agregado una nueva observación al libro: ' . $this->book->book_title,
            'created_at'  => now()
        ];
    }
}
