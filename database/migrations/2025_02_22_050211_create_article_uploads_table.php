<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateArticleUploadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('article_uploads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->longText('file_data'); // Contenido del archivo
            $table->string('file_name');   // Nombre del archivo
            $table->string('file_type');   // Tipo de archivo (ej: pdf, docx)
            $table->string('status')->default('Activo');
            $table->timestamps();

            $table->foreign('article_id')->references('id')->on('articles')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('article_uploads');
    }
}
