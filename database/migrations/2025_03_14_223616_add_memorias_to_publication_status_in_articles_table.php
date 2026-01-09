<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddMemoriasToPublicationStatusInArticlesTable extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE articles MODIFY COLUMN publication_status ENUM('no_publicado', 'aprobado', 'pagado', 'publicado', 'memorias') NOT NULL DEFAULT 'no_publicado'");
    }

    public function down()
    {
        DB::statement("ALTER TABLE articles MODIFY COLUMN publication_status ENUM('no_publicado', 'aprobado', 'pagado', 'publicado') NOT NULL DEFAULT 'no_publicado'");
    }
}
