<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class ModifyNullableFieldsInBooksTable extends Migration
{
    public function up()
    {
        // 1️⃣ Asegurar que no haya NULL en estos campos antes de cambiar a NOT NULL
        DB::statement("UPDATE books 
                       SET large_field = 'Desconocido' 
                       WHERE large_field IS NULL");
        DB::statement("UPDATE books 
                       SET specific_field = 'Desconocido' 
                       WHERE specific_field IS NULL");
        DB::statement("UPDATE books 
                       SET detailed_field = 'Desconocido' 
                       WHERE detailed_field IS NULL");
        DB::statement("UPDATE books 
                       SET peer_reviewed = 'NO' 
                       WHERE peer_reviewed IS NULL");

        Schema::table('books', function (Blueprint $table) {
            // 2️⃣ Modificar las columnas para que no permitan NULL
            $table->string('large_field')->nullable(false)->change();
            $table->string('specific_field')->nullable(false)->change();
            $table->string('detailed_field')->nullable(false)->change();
            $table->enum('peer_reviewed', ['SI', 'NO'])->default('NO')->nullable(false)->change();

            // Modificar otros campos a nullable
            $table->string('isbn_code')->nullable()->change();
            $table->date('publication_date')->nullable()->change();
            $table->string('publication_link')->nullable()->change();
            $table->string('download_link')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            // Revertir los cambios en caso de rollback
            $table->string('large_field')->nullable()->change();
            $table->string('specific_field')->nullable()->change();
            $table->string('detailed_field')->nullable()->change();
            $table->enum('peer_reviewed', ['SI', 'NO'])->default('NO')->nullable()->change();

            $table->string('isbn_code')->nullable(false)->change();
            $table->date('publication_date')->nullable(false)->change();
            $table->string('publication_link')->nullable(false)->change();
            $table->string('download_link')->nullable(false)->change();
        });
    }
}
