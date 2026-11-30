<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Salon;
use App\Models\User;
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

        $this->get($url)->assertStatus(403);

        $this->post($url . '/rejoindre', [
            'mot_de_passe' => 'incorrect',
        ])->assertStatus(403);

        $this->post($url . '/rejoindre', [
            'mot_de_passe' => 'test1234',
        ])->assertRedirect($url);

        $this->get($url)->assertStatus(200);
    }

    public function test_createur_admin()
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $reponse = $this->post('/salon', [
            'nom' => 'Salon Admin Test',
            'visibilite' => 'PUBLIC',
        ]);

        $reponse->assertStatus(201);

        $this->assertDatabaseHas('participations', [
            'utilisateur_id' => $user->id,
            'salon_id' => $reponse->json('id'),
            'role' => 'ADMIN',
        ]);
    }
}
