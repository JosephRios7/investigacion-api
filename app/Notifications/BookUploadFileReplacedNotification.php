<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookUploadFileReplacedNotification extends Notification
{
    use Queueable;

    protected $book;
    protected $fileName;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $book El libro al que pertenece el archivo reemplazado.
     * @param string $fileName El nombre del nuevo archivo.
     */
    public function __construct($book, $fileName)
    {
        $this->book = $book;
        $this->fileName = $fileName;
    }

    public function via($notifiable)
    {
        // Se usará el canal de base de datos; puedes agregar 'broadcast' si deseas tiempo real.
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'book_id'    => $this->book->id,
            'book_title' => $this->book->book_title,
            'file_name'  => $this->fileName,
            'message'    => 'Un archivo del libro "' . $this->book->book_title . '" ha sido reemplazado por "' . $this->fileName . '".',
            'created_at' => now()
        ];
    }
}
