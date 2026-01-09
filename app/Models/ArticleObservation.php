<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

class ArticleObservation extends Model
{
    use HasFactory;

    protected $fillable = ['article_id', 'observation', 'status'];

    // Relación con el artículo
    public function article()
    {
        return $this->belongsTo(Article::class);
    }

    // Accesor para obtener la fecha formateada
    public function getFormattedDateAttribute()
    {
        return Carbon::parse($this->updated_at)->setTimezone('America/Bogota')->format('d/m/Y h:i A');
    }
}
