<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class AccesCreateurTest extends TestCase
{
    use DatabaseTransactions;

    public function test_acces_createur_salon_prive()
    {
        $admin = User::factory()->create();

        $this->actingAs($admin);

        // Creer un salon prive
        $reponse = $this->post('/salon', [
            'nom' => 'Salon Prive Test',
            'visibilite' => 'PRIVE',
            'mot_de_passe' => '12345678'
        ]);

        $reponse->assertStatus(201);

        // Recuperer le code du salon
        $code = $reponse->json('code');

        // Acceder directement au salon
        $this->get('/salon/'.$code)
            ->assertStatus(200);
    }
}
