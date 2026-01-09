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
        Schema::create('manuscripts', function (Blueprint $table) {
            $table->id();
            $table->integer('ies_code')->nullable(); // Codigo_IES (ej. 1017)
            $table->string('manuscript_title'); // Nombre_Articulo
            $table->enum('publication_status', ['no_publicado', 'aprobado', 'pagado'])
                ->default('no_publicado'); // Estado_Publicacion
            $table->string('status')->default('Activo'); // status
            $table->string('observation')->nullable();
            $table->decimal("qualification", total: 4, places: 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manuscripts');
    }
};
