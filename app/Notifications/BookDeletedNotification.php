<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookDeletedNotification extends Notification
{
    use Queueable;

    protected $book;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $book El Book que fue marcado como Eliminado.
     */
    public function __construct($book)
    {
        $this->book = $book;
    }

    public function via($notifiable)
    {
        // Se usa el canal de base de datos; se puede agregar 'broadcast' si se requiere tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'book_id'            => $this->book->id,
            'book_title'         => $this->book->book_title,
            'publication_status' => $this->book->publication_status,
            'message'            => 'El Libro "' . $this->book->book_title . '" ha sido marcado como Eliminado. ',
            'created_at'         => now(),
        ];
    }
}
