<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('messages', function ($table) {
            $table->unsignedBigInteger('salon_id')->nullable()->index();
            $table->unsignedBigInteger('utilisateur_id')->nullable();
        });
    }

    public function down()
    {
        Schema::table('messages', function ($table) {
            $table->dropColumn(['salon_id', 'utilisateur_id']);
        });
    }
};
