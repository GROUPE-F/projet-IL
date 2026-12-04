<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class FermerSalonTest extends TestCase
{
    use DatabaseTransactions;

    // Tester la fermeture du salon
    public function test_fermeture_salon()
    {
        $admin = User::factory()->create();
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Fermeture',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        $createur = Participation::ajouterCreateur(
            $admin->id,
            $salon->id
        );

        $participant = Participation::ajouterMembre(
            $utilisateur->id,
            $salon->id
        );

        $this->actingAs($admin);

        $this->post('/salon/'.$salon->code.'/fermer')
            ->assertRedirect(route('home'));

        $salon->refresh();
        $createur->refresh();
        $participant->refresh();

        $this->assertFalse($salon->actif);
        $this->assertFalse($createur->present);
        $this->assertFalse($participant->present);

        $this->actingAs($utilisateur);

        $this->get('/salon/'.$salon->code)
            ->assertStatus(403);

        $this->post('/salon/'.$salon->code.'/rejoindre')
            ->assertStatus(403);
    }

    // Tester les droits de fermeture
    public function test_refus_fermeture()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();
        $moderateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Permissions',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        Participation::ajouterMembre($membre->id, $salon->id);

        $participant = Participation::ajouterMembre(
            $moderateur->id,
            $salon->id
        );

        $participant->changerRole('MODERATEUR');

        $this->actingAs($membre);

        $this->post('/salon/'.$salon->code.'/fermer')
            ->assertStatus(403);

        $this->actingAs($moderateur);

        $this->post('/salon/'.$salon->code.'/fermer')
            ->assertStatus(403);

        $salon->refresh();

        $this->assertTrue($salon->actif);
    }

    // Tester une invitation vers un salon ferme
    public function test_invitation_salon_ferme()
    {
        $admin = User::factory()->create();
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Invitation',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        $invitation = $salon->genererInvitation();

        $this->actingAs($admin);

        $this->post('/salon/'.$salon->code.'/fermer')
            ->assertRedirect(route('home'));

        $this->actingAs($utilisateur);

        $url = '/invitation/'.$invitation->token;

        $this->get($url)->assertStatus(403);

        $this->post($url)->assertStatus(403);

        $invitation->refresh();

        $this->assertFalse($invitation->utilisee);

        $this->assertDatabaseMissing('participations', [
            'utilisateur_id' => $utilisateur->id,
            'salon_id' => $salon->id
        ]);
    }
}
