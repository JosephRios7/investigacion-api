<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropBookChapterFromBooksTable extends Migration
{
    public function up()
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('book_chapter'); // Eliminar la columna book_chapter
        });
    }

    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('book_chapter')->after('book_title'); // Restaurar la columna si se hace rollback
        });
    }
}
