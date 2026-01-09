<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('research_article_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_article_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->binary('file_data')->nullable(); // Almacenar el archivo en binario
            $table->string('file_name')->nullable(); // Nombre del archivo
            $table->string('file_type')->nullable(); // Tipo MIME del archivo
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('research_article_uploads');
    }
};
