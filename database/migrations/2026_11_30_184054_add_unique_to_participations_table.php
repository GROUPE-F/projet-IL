<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('participations', function ($table) {
            $table->unique(['utilisateur_id', 'salon_id']);
        });
    }

    public function down()
    {
        Schema::table('participations', function ($table) {
            $table->dropUnique(['utilisateur_id', 'salon_id']);
        });
    }
};
