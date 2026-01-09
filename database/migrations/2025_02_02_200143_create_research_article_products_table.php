<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('research_article_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('research_article_id'); // Relación con investigación
            $table->text('name');
            $table->timestamps();

            // Clave foránea
            $table->foreign('research_article_id')->references('id')->on('research_articles')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('research_article_products');
    }
};
