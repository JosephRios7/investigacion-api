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
        Schema::table('research_article_uploads', function (Blueprint $table) {
            $table->longText('file_data')->change(); // Cambiar a LONGTEXT para almacenar base64
            //
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('research_article_uploads', function (Blueprint $table) {
            //
        });
    }
};
