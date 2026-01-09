<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('book_uploads', function (Blueprint $table) {
            // Agregar la columna 'status' después de 'file_data'
            $table->string('status')->default('Activo')->after('file_data');
        });
    }

    public function down()
    {
        Schema::table('book_uploads', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
