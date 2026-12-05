<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('participations', function ($table) {
            $table->boolean('present')->default(true);
        });
    }

    public function down()
    {
        Schema::table('participations', function ($table) {
            $table->dropColumn('present');
        });
    }
};
