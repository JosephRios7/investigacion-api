<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleUpload extends Model
{
    protected $fillable = [
        'article_id',
        'file_data',   // Contenido del archivo (podría ser almacenado en formato base64 o similar)
        'file_name',   // Nombre del archivo
        'file_type',   // Tipo de archivo (ej: pdf, docx, etc.)
        'status'       // Estado, por ejemplo 'Activo'
    ];

    // Relación con el artículo
    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}
