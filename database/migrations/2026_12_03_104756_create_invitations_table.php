<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('invitations', function ($table) {

            $table->id();

            $table->string('token')->unique();

            $table->timestamp('date_expiration');

            $table->boolean('utilisee')->default(false);

            $table->foreignId('salon_id')->constrained('salons');
        });
    }

    public function down()
    {
        Schema::dropIfExists('invitations');
    }
};
