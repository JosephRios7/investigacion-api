<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookCertificateNotification extends Notification
{
    use Queueable;

    protected $certificate;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $certificate El certificado creado o actualizado.
     */
    public function __construct($certificate)
    {
        $this->certificate = $certificate;
    }

    public function via($notifiable)
    {
        // Notificamos por base de datos
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        // Intentamos obtener el título del libro usando la relación 'book'
        $bookTitle = $this->certificate->book ? $this->certificate->book->book_title : 'Libro desconocido';

        return [
            'book_id'        => $this->certificate->book_id,
            'book_title'     => $bookTitle,
            'invoice_number' => $this->certificate->invoice_number,
            'file_name'      => $this->certificate->file_name,
            'issue_date'     => $this->certificate->issue_date,
            'message'        => 'Se ha guardado el certificado (factura ' . $this->certificate->invoice_number . ') para tu libro "' . $bookTitle . '".',
            'created_at'     => now(),
        ];
    }
}
