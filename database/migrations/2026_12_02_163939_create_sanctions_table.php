<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('sanctions', function ($table) {
            $table->id();

            $table->string('type');
            $table->string('motif');
            $table->timestamp('date')->useCurrent();
            $table->timestamp('date_fin')->nullable();

            $table->foreignId('salon_id')->constrained('salons');
            $table->foreignId('utilisateur_id')->constrained('users');
            $table->foreignId('auteur_id')->constrained('users');
        });
    }

    public function down()
    {
        Schema::dropIfExists('sanctions');
    }
};
