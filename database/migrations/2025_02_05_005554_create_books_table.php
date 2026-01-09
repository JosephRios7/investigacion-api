<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBooksTable extends Migration
{
    public function up()
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            // Campos requeridos para Book
            $table->string('book_title');
            $table->string('book_chapter');
            $table->string('isbn_code')->unique();
            $table->string('publisher');
            $table->date('publication_date');
            $table->string('publication_link');
            $table->string('download_link');
            // Otros campos si se requieren
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('books');
    }
}
