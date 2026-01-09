<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateResearchArticleClosuresTable extends Migration
{
    public function up()
    {
        Schema::create('research_article_closures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('research_article_id')->unique();
            $table->string('file_name');
            $table->string('file_type');
            $table->longText('file_data');
            $table->string('status')->default('Activo');
            $table->timestamps();

            $table->foreign('research_article_id')
                ->references('id')
                ->on('research_articles')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('research_article_closures');
    }
}
