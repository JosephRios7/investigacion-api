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
        Schema::create('article_certificates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('user_id');
            $table->string('invoice_number')->unique();
            $table->date('issue_date');
            $table->string('status')->default('Activo');
            $table->string('file_name');
            $table->longText('file_data'); // Para almacenar el PDF en base64
            $table->string('mime_type');
            $table->timestamps();

            // Relaciones (opcional, si tienes las tablas 'articles' y 'users')
            $table->foreign('article_id')->references('id')->on('articles')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('article_certificates');
    }
};
