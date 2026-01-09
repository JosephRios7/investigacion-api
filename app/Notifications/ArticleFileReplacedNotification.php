<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ArticleFileReplacedNotification extends Notification
{
    use Queueable;

    protected $article;
    protected $fileName;

    /**
     * Crea una nueva instancia de notificación.
     *
     * @param mixed $article El artículo relacionado al archivo reemplazado.
     * @param string $fileName El nombre del nuevo archivo.
     */
    public function __construct($article, $fileName)
    {
        $this->article = $article;
        $this->fileName = $fileName;
    }

    public function via($notifiable)
    {
        // Canal de base de datos (puedes agregar 'broadcast' para tiempo real)
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'article_id'    => $this->article->id,
            'article_title' => $this->article->article_title,
            'file_name'     => $this->fileName,
            'message'       => 'Un archivo del artículo "' . $this->article->article_title . '" ha sido reemplazado por "' . $this->fileName . '".',
            'created_at'    => now()
        ];
    }
}
