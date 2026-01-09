<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleCertificate extends Model
{
    protected $table = 'article_certificates';

    protected $fillable = [
        'article_id',
        'user_id',
        'invoice_number',
        'issue_date',
        'status',
        'file_name',
        'file_data',
        'mime_type',
        'comment',
    ];

    // Relaciones opcionales
    public function Article()
    {
        return $this->belongsTo(Article::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
