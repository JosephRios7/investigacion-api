<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateArticlesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('kn_field')->nullable(); // KN('JOS - FER Ingresado','FER Ingresado','FER Ingresado')
            $table->integer('ies_code')->nullable(); // Codigo_IES (ej. 1017)
            $table->string('publication_code')->unique()->nullable(); // Codigo_publicacion
            $table->string('publication_type')->default('REVISTA'); // Tipo_Publicacion
            $table->string('journal_name'); // Nombre Revista
            $table->string('issn_code')->unique(); // Codigo_ISSN
            $table->string('indexed_database'); // Base_Datos_Indexada
            $table->string('journal_number')->nullable(); // Numero_Revista
            $table->string('article_title'); // Nombre_Articulo
            $table->string('event_name')->nullable(); // Nombre Evento
            $table->date('publication_date')->nullable(); // Fecha PublicaciOn
            $table->string('impact_category')->default('NO APLICA'); // IMPACTO (default: 'NO APLICA')
            $table->string('quartile')->default('NO APLICA'); // Cuartil (default: 'NO APLICA')
            $table->string('ca_code')->nullable(); // Cod_CA
            $table->string('broad_field'); // Campo_amplio
            $table->string('ce_code')->nullable(); // Cod_CE
            $table->string('specific_field'); // Campo especIfico
            $table->string('cd_code')->nullable(); // Cod CD
            $table->string('detailed_field'); // Campo detallado
            $table->string('research_line'); // LINEA DE INVESTIGACION
            $table->string('document_type_id')->default('CEDULA'); // Tipo documento Id (default: 'CEDULA')
            $table->string('impact_factor'); // Impacto
            $table->enum('publication_status', ['no_publicado', 'aprobado', 'pagado', 'publicado'])
                ->default('no_publicado'); // Estado_Publicacion
            $table->string('status')->default('Activo'); // status
            $table->string('publication_link')->nullable(); // Link publicaciOn
            $table->string('journal_link')->nullable(); // Link revista
            $table->string('doi')->nullable(); // DOI
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('articles');
    }
}
