<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Invitation;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class InvitationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_invitation()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Invitation',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        // Generer une invitation
        $this->actingAs($admin);

        $reponse = $this->post('/salon/'.$salon->code.'/invitation');
        $reponse->assertStatus(200);

        $invitation = Invitation::where('salon_id', $salon->id)->firstOrFail();

        $this->assertTrue($invitation->estValide());

        // Utiliser l'invitation
        $this->actingAs($membre);

        $url = '/invitation/'.$invitation->token;

        $reponse = $this->get($url);
        $reponse->assertStatus(200);

        $invitation->refresh();
        $this->assertFalse($invitation->utilisee);

        $reponse = $this->post($url);
        $reponse->assertRedirect('/salon/'.$salon->code);

        // Verifier la participation
        $this->assertDatabaseHas('participations', [
            'salon_id' => $salon->id,
            'utilisateur_id' => $membre->id,
            'role' => 'MEMBRE'
        ]);

        // Verifier que l'invitation est utilisee
        $invitation->refresh();
        $this->assertTrue($invitation->utilisee);

        // Refuser une deuxieme utilisation
        $reponse = $this->post($url);
        $reponse->assertStatus(403);
    }

    public function test_invitation_expiree()
    {
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Expiration',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        $invitation = $salon->genererInvitation();

        // Faire expirer l'invitation
        $invitation->date_expiration = now()->subHours(1);
        $invitation->save();

        $this->assertFalse($invitation->estValide());

        $this->actingAs($utilisateur);

        $reponse = $this->post('/invitation/'.$invitation->token);
        $reponse->assertStatus(403);
    }
}
