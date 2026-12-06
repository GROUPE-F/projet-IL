<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class CreationFormulaireTest extends TestCase
{
    use DatabaseTransactions;

    public function test_creation_depuis_formulaire()
    {
        $utilisateur = User::factory()->create();

        $this->actingAs($utilisateur);

        // Creer un salon depuis le formulaire
        $reponse = $this->post('/salons/creer', [
            'nom' => 'Salon Formulaire Test',
            'visibilite' => 'PUBLIC',
        ]);

        // Recuperer le salon cree
        $salon = Salon::where('nom', 'Salon Formulaire Test')
            ->firstOrFail();

        // Verifier la redirection
        $reponse->assertRedirect('/salon/' . $salon->code);

        // Verifier le role du createur
        $this->assertDatabaseHas('participations', [
            'salon_id' => $salon->id,
            'utilisateur_id' => $utilisateur->id,
            'role' => 'ADMIN',
        ]);
    }
}
