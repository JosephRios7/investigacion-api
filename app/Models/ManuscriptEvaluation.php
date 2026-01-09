<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManuscriptEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'evaluation_date',
        'evaluator_id',
        'manuscript_id',
        'manuscript_title',
        'manuscript_number',
        'title_rating',
        'title_comment',
        'abstract_rating',
        'abstract_comment',
        'keywords_rating',
        'keywords_comment',
        'tables_figures_rating',
        'tables_figures_comment',
        'introduction_rating',
        'introduction_comment',
        'methodology_rating',
        'methodology_comment',

        'results_rating',
        'results_comment',
        'analysis_rating',
        'analysis_comment',
        'conclusions_rating',
        'conclusions_comment',
        
        'references_rating',
        'references_comment',
        'extension_rating',
        'extension_comment',
        'progress_rating',
        'progress_comment',
        'clarity_rating',
        'clarity_comment',
        'title_total',
        'abstract_total',
        'keywords_total',
        'tables_figures_total',
        'introduction_total',
        'methodology_total',
        'results_total',
        'conclusions_total',
        'analysis_total',
        'references_total',
        'extension_total',
        'progress_total',
        'clarity_total',
        'final_score',
        'verdict',
        'manuscript_category'
    ];

    // Relación con el usuario (Evaluador - Usuario en sesión)
    public function evaluator()
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    // Relación con el manuscrito
    public function manuscript()
    {
        return $this->belongsTo(Manuscript::class, 'manuscript_id');
    }
}
