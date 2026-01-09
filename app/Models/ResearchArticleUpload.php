<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class ResearchArticleUpload extends Model
{
    use HasFactory;

    protected $fillable = [        
        'research_article_id',
        'user_id',
        'file_name',
        'file_type',
        'file_data' // Se guarda el archivo aquí
        ];

    public function research()
    {
        return $this->belongsTo(ResearchArticles::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}