<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManuscriptMember extends Model
{
    protected $fillable = [
        'manuscript_id',
        'user_id',
        'dedication',      // Ejemplo: FULL_TIME, PART_TIME
    ];

    // Relación con el artículo
    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class);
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
