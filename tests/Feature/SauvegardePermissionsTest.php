<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class SauvegardePermissionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_permissions_sauvegarde()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();
        $moderateur = User::factory()->create();

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Permissions',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter les participants
        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($membre->id, $salon->id);

        $participant = Participation::ajouterMembre(
            $moderateur->id,
            $salon->id
        );

        $participant->changerRole('MODERATEUR');

        // Essayer sans connexion
        $this->post('/salon/'.$salon->code.'/sauvegarder')
            ->assertStatus(401);

        // Essayer avec un membre
        $this->actingAs($membre);

        $this->post('/salon/'.$salon->code.'/sauvegarder')
            ->assertStatus(403);

        // Essayer avec un moderateur
        $this->actingAs($moderateur);

        $this->post('/salon/'.$salon->code.'/sauvegarder')
            ->assertStatus(403);

        // Sauvegarder avec l'administrateur
        $this->actingAs($admin);

        $this->post('/salon/'.$salon->code.'/sauvegarder')
            ->assertRedirect(route('home'));

        // Essayer de reprendre avec un membre
        $this->actingAs($membre);

        $this->post('/salon/'.$salon->code.'/reprendre')
            ->assertStatus(403);

        // Essayer de reprendre avec un moderateur
        $this->actingAs($moderateur);

        $this->post('/salon/'.$salon->code.'/reprendre')
            ->assertStatus(403);

        // Reprendre avec l'administrateur
        $this->actingAs($admin);

        $this->post('/salon/'.$salon->code.'/reprendre')
            ->assertRedirect('/salon/'.$salon->code);
    }
}
