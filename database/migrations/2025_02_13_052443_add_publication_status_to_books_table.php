<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPublicationStatusToBooksTable extends Migration
{
    public function up()
    {
        Schema::table('books', function (Blueprint $table) {
            $table->enum('publication_status', ['no_publicado', 'aprobado', 'publicado'])
                ->default('no_publicado')
                ->after('status'); // Ubicar el campo después de 'status'
        });
    }

    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('publication_status');
        });
    }
}
