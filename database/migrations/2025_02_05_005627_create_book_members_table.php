<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBookMembersTable extends Migration
{
    public function up()
    {
        Schema::create('book_members', function (Blueprint $table) {
            $table->id();
            // Relación con el libro
            $table->unsignedBigInteger('book_id');
            // Relación con el usuario (quien ya está asociado a una persona)
            $table->unsignedBigInteger('user_id');
            // Campo para "uni_relationship" (relación universitaria)
            $table->string('uni_relationship');
            $table->timestamps();

            // Claves foráneas
            $table->foreign('book_id')->references('id')->on('books')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('book_members');
    }
}
