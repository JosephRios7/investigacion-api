<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTotalBudgetToResearchArticlesTable extends Migration
{
    public function up()
    {
        Schema::table('research_articles', function (Blueprint $table) {
            // Agrega el campo total_budget con 15 dígitos en total y 2 decimales.
            $table->decimal('total_budget', 15, 2)->after('budget_three')->nullable();
        });
    }

    public function down()
    {
        Schema::table('research_articles', function (Blueprint $table) {
            $table->dropColumn('total_budget');
        });
    }
}
