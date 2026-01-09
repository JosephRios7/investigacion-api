<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('manuscript_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manuscript_id')->constrained('manuscripts')->onDelete('cascade'); // ID del manuscrito
            $table->foreignId('evaluator_id')->constrained('users')->onDelete('cascade'); // Usuario en sesión
            $table->string('manuscript_category');
            $table->date('evaluation_date');
            $table->string('manuscript_title');
            $table->string('manuscript_number')->unique();
            $table->integer('title_rating');
            $table->text('title_comment')->nullable();
            $table->integer('abstract_rating');
            $table->text('abstract_comment')->nullable();
            $table->integer('keywords_rating');
            $table->text('keywords_comment')->nullable();
            $table->integer('tables_figures_rating');
            $table->text('tables_figures_comment')->nullable();
            $table->integer('introduction_rating');
            $table->text('introduction_comment')->nullable();
            $table->integer('methodology_rating');
            $table->text('methodology_comment')->nullable();

            $table->integer('results_rating')->nullable();// no va en revision
            $table->text('results_comment')->nullable();

            $table->integer('analysis_rating')->nullable(); // no va en research
            $table->text('analysis_comment')->nullable();

            $table->integer('conclusions_rating')->nullable(); // no va en research
            $table->text('conclusions_comment')->nullable();


            $table->integer('references_rating');
            $table->text('references_comment')->nullable();
            $table->integer('extension_rating');
            $table->text('extension_comment')->nullable();
            $table->integer('progress_rating');
            $table->text('progress_comment')->nullable();
            $table->integer('clarity_rating');
            $table->text('clarity_comment')->nullable();

            // Campos de totalización
            $table->integer('title_total');
            $table->integer('abstract_total');
            $table->integer('keywords_total');
            $table->integer('tables_figures_total');
            $table->integer('introduction_total');
            $table->integer('methodology_total');

            $table->integer('results_total')->nullable();
            $table->integer('analysis_total')->nullable();
            $table->integer('conclusions_total')->nullable();

            $table->integer('references_total');
            $table->integer('extension_total');
            $table->integer('progress_total');
            $table->integer('clarity_total');

            $table->integer('final_score');
            $table->enum('verdict', ['Aceptado', 'Rechazado']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manuscript_evaluations');
    }
};
