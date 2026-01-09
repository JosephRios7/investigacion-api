<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Article extends Model
{
    protected $fillable = [
        'kn_field',
        'ies_code',
        'publication_code',
        'publication_type',
        'journal_name',
        'issn_code',
        'indexed_database',
        'journal_number',
        'article_title',
        'event_name',
        'publication_date',
        'impact_category',
        'quartile',
        'ca_code',
        'broad_field',
        'ce_code',
        'specific_field',
        'cd_code',
        'detailed_field',
        'research_line',
        'document_type_id',
        'impact_factor',
        'publication_status',
        'status',
        'publication_link',
        'journal_link',
        'doi',
        'validation',
        'payment',
    ];

    // Relación con los miembros del artículo
    public function members()
    {
        // Cargamos el usuario relacionado
        return $this->hasMany(ArticleMember::class)->with('user.people');
    }

    // Relación con los uploads (archivos) del artículo
    public function uploads()
    {
        return $this->hasMany(ArticleUpload::class);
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
        return $this->hasMany(ArticleObservation::class);
    }
    public static function generarCodigoArticuloRegional()
    {
        return self::generarCodigo('DIPR');
    }

    public static function generarCodigoArticuloMundial()
    {
        return self::generarCodigo('DIPM');
    }

    public static function generarCodigoArticuloMemoria()
    {
        return self::generarCodigo('DIPME', true);
    }

    private static function generarCodigo($prefix, $shortYear = false)
    {
        $currentYear = $shortYear ? date('y') : date('Y');
        $lastRecord = DB::table('articles')
            ->where('publication_code', 'like', "{$prefix}-{$currentYear}-%")
            ->orderBy('publication_code', 'desc')
            ->first();

        $nuevoNumero = $lastRecord ? ((int) substr($lastRecord->publication_code, -3)) + 1 : 1;
        $secuencia = str_pad($nuevoNumero, 3, '0', STR_PAD_LEFT);
        return "{$prefix}-{$currentYear}-{$secuencia}";
    }
    
}
