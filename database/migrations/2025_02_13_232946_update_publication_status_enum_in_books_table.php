<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdatePublicationStatusEnumInBooksTable extends Migration
{
    public function up()
    {
        Schema::table('books', function (Blueprint $table) {
            // Se actualiza el enum para incluir 'pagado'
            $table->enum('publication_status', ['no_publicado', 'aprobado', 'pagado', 'publicado'])
                ->default('no_publicado')
                ->change();
        });
    }

    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            // Revertir al enum original sin 'pagado'
            $table->enum('publication_status', ['no_publicado', 'aprobado', 'publicado'])
                ->default('no_publicado')
                ->change();
        });
    }
}
