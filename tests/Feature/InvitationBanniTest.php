<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class InvitationBanniTest extends TestCase
{
    use DatabaseTransactions;

    public function test_invitation_utilisateur_banni()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Bannissement',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($membre->id, $salon->id);

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Bannir le membre
        $this->post('/salon/'.$salon->code.'/bannir/'.$membre->id)
            ->assertStatus(200);

        // Generer une invitation
        $invitation = $salon->genererInvitation();

        // Connecter le membre banni
        $this->actingAs($membre);

        // Refuser l'acces direct
        $this->get('/salon/'.$salon->code)
            ->assertStatus(403);

        // Refuser de rejoindre le salon
        $this->post('/salon/'.$salon->code.'/rejoindre')
            ->assertStatus(403);

        // Refuser l'utilisation de l'invitation
        $this->post('/invitation/'.$invitation->token)
            ->assertStatus(403);

        // Verifier que l'invitation reste inutilisee
        $invitation->refresh();

        $this->assertFalse($invitation->utilisee);

        // Refuser l'affichage de l'invitation
        $this->get('/invitation/'.$invitation->token)
            ->assertStatus(403);
    }
}
