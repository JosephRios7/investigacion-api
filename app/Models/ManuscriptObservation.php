<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

class ManuscriptObservation extends Model
{
    use HasFactory;

    protected $fillable = ['manuscript_id', 'observation', 'status'];

    // Relación con el manuscrito
    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class);
    }

    // Accesor para obtener la fecha formateada
    public function getFormattedDateAttribute()
    {
        return Carbon::parse($this->updated_at)->setTimezone('America/Bogota')->format('d/m/Y h:i A');
    }
}
