<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('research_article_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_article_id')->constrained('research_articles')->onDelete('cascade'); // Relación con proyectos
            $table->text('observation');
            $table->string('status')->default('Activo'); // "Activo" o "Eliminado"
            $table->timestamps();
        
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('research_article_observations');
    }
};
