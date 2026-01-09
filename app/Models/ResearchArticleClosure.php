<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResearchArticleClosure extends Model
{
    protected $fillable = [
        'research_article_id',
        'file_name',
        'file_type',
        'file_data',
        'status'
    ];

    public function researchArticle()
    {
        return $this->belongsTo(ResearchArticles::class);
    }
}
