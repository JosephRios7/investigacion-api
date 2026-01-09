<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOptionalFieldsToPeopleTable extends Migration
{
    public function up()
    {
        Schema::table('people', function (Blueprint $table) {
            $table->string('nationality', 100)->nullable()->after('email');
            $table->string('gender', 50)->nullable()->after('nationality');
            $table->string('orcid', 100)->nullable()->after('gender');
        });
    }

    public function down()
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn(['nationality', 'gender', 'orcid']);
        });
    }
}
