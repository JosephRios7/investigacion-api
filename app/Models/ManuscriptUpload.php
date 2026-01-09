<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManuscriptUpload extends Model
{
    protected $fillable = [
        'manuscript_id',
        'file_data',   // Contenido del archivo (podría ser almacenado en formato base64 o similar)
        'file_name',   // Nombre del archivo
        'file_type',   // Tipo de archivo (ej: pdf, docx, etc.)
        'status'       // Estado, por ejemplo 'Activo'
    ];

    // Relación con el artículo
    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class);
    }
}
