<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ResearchArticleObservation extends Model
{
    use HasFactory;
    protected $fillable = ['research_article_id', 'observation', 'status'];

    // Relación con ResearchArticles
    public function research()
    {
        return $this->belongsTo(ResearchArticles::class, 'research_article_id');
    }

    // Obtener la fecha formateada en la zona horaria de Ecuador
    public function getFormattedDateAttribute()
    {
        return Carbon::parse($this->updated_at)->setTimezone('America/Bogota')->format('d/m/Y h:i A');
    }

    
}
