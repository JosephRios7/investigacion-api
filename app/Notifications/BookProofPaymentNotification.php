<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookProofPaymentNotification extends Notification
{
    use Queueable;

    protected $book;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $book El libro actualizado tras subir el comprobante de pago.
     */
    public function __construct($book)
    {
        $this->book = $book;
    }

    public function via($notifiable)
    {
        // Se usará el canal de base de datos; se puede agregar 'broadcast' para tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'book_id'            => $this->book->id,
            'book_title'         => $this->book->book_title,
            'publication_status' => $this->book->publication_status,
            'message'            => 'El comprobante de pago ha sido enviado. Libro "' . $this->book->book_title,
            'created_at'         => now()
        ];
    }
}
