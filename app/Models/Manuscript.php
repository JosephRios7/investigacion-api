<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;

class Manuscript extends Model
{
    protected $fillable = [
        'ies_code',
        'manuscript_title',
        'publication_status',
        'status',
        'observation',
        'qualification',
        'validation',
        'payment',

    ];

    // Relación con los miembros
    public function members()
    {
        // Cargamos el usuario relacionado
        return $this->hasMany(ManuscriptMember::class)->with('user.people');
    }

    // Relación con los uploads (archivos) 
    public function uploads()
    {
        return $this->hasMany(ManuscriptUpload::class);
    }

    // Accesor para obtener la fecha de publicación formateada
    public function getFormattedPublicationDateAttribute()
    {
        return $this->publication_date
            ? Carbon::parse($this->publication_date)->setTimezone('America/Bogota')->format('d/m/Y')
            : null;
    }
    public function observations()
    {
        return $this->hasMany(ManuscriptObservation::class);
    }

    public function evaluation()
    {
        return $this->hasOne(ManuscriptEvaluation::class);
    }
}
