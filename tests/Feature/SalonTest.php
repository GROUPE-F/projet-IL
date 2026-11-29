<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Salon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class SalonTest extends TestCase
{
    use DatabaseTransactions;

    public function test_acces_salon_prive()
    {
        $salon = Salon::create([
            'nom' => 'Salon de test',
            'visibilite' => 'PRIVE',
            'mot_de_passe' => Hash::make('test1234'),
            'actif' => true,
        ]);

        $url = '/salon/' . $salon->code;

        // Acces sans autorisation
        $this->get($url)->assertStatus(403);

        // Mot de passe incorrect
        $this->post($url . '/rejoindre', [
            'mot_de_passe' => 'incorrect',
        ])->assertStatus(403);

        // Mot de passe correct
        $this->post($url . '/rejoindre', [
            'mot_de_passe' => 'test1234',
        ])->assertRedirect($url);

        // Acces autorise
        $this->get($url)->assertStatus(200);
    }
}
