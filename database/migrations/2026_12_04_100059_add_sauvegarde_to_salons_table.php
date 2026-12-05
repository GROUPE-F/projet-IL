<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Ajouter la colonne
    public function up()
    {
        Schema::table('salons', function ($table) {
            $table->boolean('sauvegarde')->default(false);
        });
    }

    // Supprimer la colonne
    public function down()
    {
        Schema::table('salons', function ($table) {
            $table->dropColumn('sauvegarde');
        });
    }
};
