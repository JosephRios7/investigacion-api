<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFileFieldsToResearchArticleProductsTable extends Migration
{
    public function up()
    {
        Schema::table('research_article_products', function (Blueprint $table) {
            $table->longText('file_data')->nullable()->after('name');
            $table->string('file_name')->nullable()->after('file_data');
            $table->string('file_type')->nullable()->after('file_name');
            $table->string('status')->nullable()->after('file_type');
        });
    }

    public function down()
    {
        Schema::table('research_article_products', function (Blueprint $table) {
            $table->dropColumn(['file_data', 'file_name', 'file_type', 'status']);
        });
    }
}
