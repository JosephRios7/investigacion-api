<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResearchArticleProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'research_article_id',
        'name',
        'file_name',
        'file_type',
        'file_data',
        'status',
    ];

    public function researchArticle()
    {
        return $this->belongsTo(ResearchArticles::class, 'research_article_id');
    }
}
