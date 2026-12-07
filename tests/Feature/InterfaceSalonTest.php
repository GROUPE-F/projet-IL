<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class InterfaceSalonTest extends TestCase
{
    use DatabaseTransactions;

    public function test_affichage_interface_salon()
    {
        $this->withoutVite();

        $admin = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Integration',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        $this->actingAs($admin);

        // Verifier la page HTML
        $this->get('/salon/'.$salon->code, [
            'Accept' => 'text/html'
        ])
            ->assertStatus(200)
            ->assertViewIs('salon')
            ->assertSee('Salon Integration');

        // Verifier la reponse JSON
        $this->getJson('/salon/'.$salon->code)
            ->assertStatus(200)
            ->assertJsonPath('code', $salon->code);

        // Connecter un utilisateur exterieur au salon
        $utilisateur = User::factory()->create();

        $this->actingAs($utilisateur);

        // Refuser l'acces a l'interface
        $this->get('/salon/'.$salon->code, [
            'Accept' => 'text/html'
        ])->assertStatus(403);
    }
}
