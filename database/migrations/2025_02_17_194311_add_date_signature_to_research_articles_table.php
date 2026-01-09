<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDateSignatureToResearchArticlesTable extends Migration
{
    public function up()
    {
        Schema::table('research_articles', function (Blueprint $table) {
            // Agrega la columna date_signature de tipo date. 
            // Se usa nullable() en caso de que este dato no sea obligatorio al momento de la creación.
            $table->string('date_signature')->nullable()->after('date_end');
        });
    }

    public function down()
    {
        Schema::table('research_articles', function (Blueprint $table) {
            // Remueve la columna en caso de rollback.
            $table->dropColumn('date_signature');
        });
    }
}
