<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Book extends Model
{
    protected $fillable = [
        'code',
        'book_title',
        // 'book_chapter',
        'isbn_code',
        'pages',
        'broad_field',
        'specific_field',
        'detailed_field',
        'ca_code',
        'ce_code',
        'cd_code',
        'peer_reviewed',
        'affiliation',
        'doi',
        'publisher',
        'publication_date',
        'publication_link',
        'download_link',
        'status',
        'publication_status',
        'validation',
        'payment',
    ];

    // Relación con los miembros del libro
    public function members() 
    {
        // Cargamos el usuario y, a su vez, el registro People asociado.
        return $this->hasMany(BookMember::class)->with('user.people');
        // return $this->hasMany(BookMember::class);
    }

    // Relación con los archivos subidos
    public function uploads()
    {
        return $this->hasMany(BookUpload::class);
    }

    public function getFormattedDateAttribute()
    {
        return Carbon::parse($this->publication_date)->setTimezone('America/Bogota')->format('d/m/Y');
    }
    public function observations()
    {
        return $this->hasMany(BookObservation::class);
    }
    public static function generarCodigoBook()
    {
        return self::generarCodigo('DIPL');
    }

    private static function generarCodigo($prefix, $shortYear = false)
    {
        $currentYear = $shortYear ? date('y') : date('Y');
        $lastRecord = DB::table('books')
            ->where('code', 'like', "{$prefix}-{$currentYear}-%")
            ->orderBy('code', 'desc')
            ->first();

        $nuevoNumero = $lastRecord ? ((int) substr($lastRecord->code, -3)) + 1 : 1;
        $secuencia = str_pad($nuevoNumero, 3, '0', STR_PAD_LEFT);
        return "{$prefix}-{$currentYear}-{$secuencia}";
    }
}
