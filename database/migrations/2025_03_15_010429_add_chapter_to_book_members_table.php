<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddChapterToBookMembersTable extends Migration
{
    public function up()
    {
        Schema::table('book_members', function (Blueprint $table) {
            $table->string('chapter')->nullable()->after('participation'); // Agregar el campo después de 'participation'
        });
    }

    public function down()
    {
        Schema::table('book_members', function (Blueprint $table) {
            $table->dropColumn('chapter'); // Eliminar el campo en rollback
        });
    }
}
