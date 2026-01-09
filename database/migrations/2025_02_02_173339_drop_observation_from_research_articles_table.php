<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropObservationFromResearchArticlesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('research_articles', function (Blueprint $table) {
            $table->dropColumn('observation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('research_articles', function (Blueprint $table) {
            // En el método down se vuelve a agregar la columna
            $table->string('observation')->nullable()->after('impact');
        });
    }
}
