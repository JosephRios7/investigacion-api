<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBookCertificatesTable extends Migration
{
    public function up()
    {
        Schema::create('book_certificates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('book_id');
            $table->unsignedBigInteger('user_id');
            $table->string('invoice_number')->unique();
            $table->date('issue_date');
            $table->string('status')->default('Activo');
            $table->string('file_name');
            $table->longText('file_data'); // Para almacenar el PDF en base64
            $table->string('mime_type');
            $table->timestamps();

            // Relaciones (opcional, si tienes las tablas 'books' y 'users')
            $table->foreign('book_id')->references('id')->on('books')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('book_certificates');
    }
}
