<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBookUploadsTable extends Migration
{
    public function up()
    {
        Schema::create('book_uploads', function (Blueprint $table) {
            $table->id();
            // Relación con el Book
            $table->unsignedBigInteger('book_id');
            // Nombre del archivo (podría ser original o generado)
            $table->string('file_name');
            // Tipo de archivo: por ejemplo "book_published" o "evaluation_backup" 
            $table->string('file_type');
            // Contenido del archivo, o bien podrías almacenar la ruta
            // Si deseas almacenar en la base de datos, usa 'longText'
            $table->longText('file_data');
            $table->timestamps();

            // Clave foránea
            $table->foreign('book_id')->references('id')->on('books')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('book_uploads');
    }
}
