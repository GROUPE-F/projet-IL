<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ConfidentialiteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_nomination_sans_donnees_personnelles()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        // Creer un salon public
        $salon = Salon::create([
            'nom' => 'Salon Test Confidentialite',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($membre->id, $salon->id);

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Nommer le membre moderateur
        $reponse = $this->post(
            '/salon/'.$salon->code.'/moderateur/'.$membre->id
        );

        $reponse->assertStatus(200);

        // Verifier le nouveau role
        $reponse->assertJsonPath('role', 'MODERATEUR');

        // Verifier que les donnees personnelles ne sont pas exposees
        $reponse->assertJsonMissingPath('utilisateur.email');
        $reponse->assertJsonMissingPath('utilisateur.password');
    }
}
