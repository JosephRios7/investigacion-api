<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManuscriptCertificate extends Model
{
    protected $table = 'manuscript_certificates';

    protected $fillable = [
        'manuscript_id',
        'user_id',
        'invoice_number',
        'academic_cycle',
        'issue_date',
        'status',
        'file_name',
        'file_data',
        'mime_type',
        'comment',
    ];

    // Relaciones opcionales
    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
