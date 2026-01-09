<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('research_article_uploads', function (Blueprint $table) {
            $table->string('status')->default('Activo'); // Activo | Eliminado
        });
    }

    public function down()
    {
        Schema::table('research_article_uploads', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }

};
