<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('participations', function ($table) {
            $table->boolean('exclu')->default(false);
        });
    }

    public function down()
    {
        Schema::table('participations', function ($table) {
            $table->dropColumn('exclu');
        });
    }
};
