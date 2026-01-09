<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleMember extends Model
{
    protected $fillable = [
        'article_id',
        'user_id',
        'dedication',      // Ejemplo: FULL_TIME, PART_TIME
        'participation',   // 'AUTOR' o 'COAUTOR', con default 'AUTOR'
    ];

    // Relación con el artículo
    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    // Relación con el usuario
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Si es necesario cargar el modelo relacionado People (si se maneja de forma similar a BookMember)
    public function person()
    {
        return $this->belongsTo(People::class, 'user_id');
    }
}
