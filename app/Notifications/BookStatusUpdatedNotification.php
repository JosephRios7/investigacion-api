<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookStatusUpdatedNotification extends Notification
{
    use Queueable;

    protected $book;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $book El Book actualizado.
     */
    public function __construct($book)
    {
        $this->book = $book;
    }

    public function via($notifiable)
    {
        // Se usará el canal de base de datos; puedes agregar 'broadcast' si requieres tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'book_id'            => $this->book->id,
            'book_title'         => $this->book->book_title,
            'publication_status' => $this->book->publication_status,
            'message'            => 'El libro "' . $this->book->book_title . '" ha cambiado su estado de publicación a: ' . $this->book->publication_status,
            'created_at'         => now(),
        ];
    }
}
