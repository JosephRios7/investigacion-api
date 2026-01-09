<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveUniRelationshipFromBookMembersTable extends Migration
{
    public function up()
    {
        Schema::table('book_members', function (Blueprint $table) {
            if (Schema::hasColumn('book_members', 'uni_relationship')) {
                $table->dropColumn('uni_relationship');
            }
        });
    }

    public function down()
    {
        Schema::table('book_members', function (Blueprint $table) {
            $table->string('uni_relationship')->after('user_id');
        });
    }
}
