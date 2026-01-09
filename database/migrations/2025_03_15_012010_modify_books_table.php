<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyBooksTable extends Migration
{
    public function up()
    {
        Schema::table('books', function (Blueprint $table) {
            // Renombrar la columna large_field a broad_field
            $table->renameColumn('large_field', 'broad_field');
            // Agregar nuevas columnas como VARCHAR(255) y NOT NULL
            $table->string('ca_code', 255)->after('detailed_field');
            $table->string('ce_code', 255)->after('ca_code');
            $table->string('cd_code', 255)->after('ce_code');
        });
    }

    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            // Renombrar broad_field a large_field de vuelta
            $table->renameColumn('broad_field', 'large_field');

            // Eliminar las columnas agregadas en rollback
            $table->dropColumn(['ca_code', 'ce_code', 'cd_code']);
        });
    }
}
