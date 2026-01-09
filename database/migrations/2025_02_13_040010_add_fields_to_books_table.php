<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldsToBooksTable extends Migration
{
    public function up()
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('code')->unique()->nullable()->after('id'); // Permitir nulos temporalmente
            $table->integer('pages')->nullable()->after('book_chapter');
            $table->string('large_field')->nullable()->after('pages');
            $table->string('specific_field')->nullable()->after('large_field');
            $table->string('detailed_field')->nullable()->after('specific_field');
            $table->enum('peer_reviewed', ['SI', 'NO'])->default('NO')->after('detailed_field');
            $table->enum('affiliation', ['SI', 'NO'])->default('NO')->after('peer_reviewed');
            $table->string('doi')->unique()->nullable()->after('affiliation');
        });
    }

    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['code', 'pages', 'large_field', 'specific_field', 'detailed_field', 'peer_reviewed', 'affiliation', 'doi']);
        });
    }
}
