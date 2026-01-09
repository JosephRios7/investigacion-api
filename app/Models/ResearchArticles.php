<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ResearchArticles extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'name_project',
        'faculty',
        'rcu',
        'date_ini',
        'date_end',
        'status',
        'advance',
        'impact',
        // 'observation',
        'budget_one',
        'budget_two',
        'budget_three',
        'total_budget',
        'invest_line', // <== Nuevo campo agregado
        'date_signature',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    public function members()
    {
        return $this->hasMany(ResearchArticlesMembers::class, 'research_article_id');
    }
    public function products()
    {
        return $this->hasMany(ResearchArticleProduct::class, 'research_article_id');
    }
    public function closure()
    {
        return $this->hasOne(ResearchArticleClosure::class, 'research_article_id');
    }
    // En App\Models\User.php

    public function researchArticlesMembers()
    {
        return $this->hasMany(ResearchArticlesMembers::class, 'user_id');
    }
}
