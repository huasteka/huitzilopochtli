<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

// Each order line needs its own id: JSON:API keeps one resource per type and id
class AddIdToOrderLineTables extends Migration
{
    public function up()
    {
        foreach (['merchandise_sale', 'merchandise_purchase'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->increments('id');
            });
        }
    }

    public function down()
    {
        foreach (['merchandise_sale', 'merchandise_purchase'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('id');
            });
        }
    }
}
