<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->enum('validation', ['validated', 'not_validated'])->default('not_validated')->after('id');
        });
    }

    public function down()
    {
        Schema::table('manuscripts', function (Blueprint $table) {
            $table->dropColumn('validation');
        });
    }
};
