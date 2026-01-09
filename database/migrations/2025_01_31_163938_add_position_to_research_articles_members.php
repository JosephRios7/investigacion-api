<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('research_articles_members', function (Blueprint $table) {
            $table->string('position', 250)->nullable()->after('user_id'); // Agrega la columna después de 'user_id'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('research_articles_members', function (Blueprint $table) {
            $table->dropColumn('position'); // Elimina la columna en caso de rollback
        });
    }
};
