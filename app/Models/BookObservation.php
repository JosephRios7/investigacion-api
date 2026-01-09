<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

class BookObservation extends Model
{
    use HasFactory;

    protected $fillable = ['book_id', 'observation', 'status'];

    // Relación con el libro
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    // Accesor para obtener la fecha formateada
    public function getFormattedDateAttribute()
    {
        return Carbon::parse($this->updated_at)->setTimezone('America/Bogota')->format('d/m/Y h:i A');
    }
}
