<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddParticipationToBookMembersTable extends Migration
{
    public function up()
    {
        Schema::table('book_members', function (Blueprint $table) {
            $table->enum('participation', ['AUTOR', 'COAUTOR'])->nullable()->after('user_id');
        });
    }

    public function down()
    {
        Schema::table('book_members', function (Blueprint $table) {
            $table->dropColumn('participation');
        });
    }
}
