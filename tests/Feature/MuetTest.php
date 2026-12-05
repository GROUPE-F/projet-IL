<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class MuetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_mise_en_sourdine()
    {
        $admin = User::factory()->create();
        $moderateur = User::factory()->create();
        $membre = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Muet',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        Participation::create([
            'utilisateur_id' => $moderateur->id,
            'salon_id' => $salon->id,
            'role' => 'MODERATEUR',
        ]);

        Participation::ajouterMembre($membre->id, $salon->id);

        $url = '/salon/' . $salon->code . '/muet/';

        // Un membre ne peut pas rendre muet
        $this->actingAs($membre);
        $this->post($url . $moderateur->id)->assertStatus(403);

        // Un moderateur ne peut pas rendre muet un admin
        $this->actingAs($moderateur);
        $this->post($url . $admin->id)->assertStatus(403);

        // Un moderateur peut rendre muet un membre
        $this->post($url . $membre->id)->assertStatus(200);

        $this->assertDatabaseHas('participations', [
            'utilisateur_id' => $membre->id,
            'salon_id' => $salon->id,
            'muet' => true,
        ]);

        // Un admin peut rendre muet un moderateur
        $this->actingAs($admin);
        $this->post($url . $moderateur->id)->assertStatus(200);

        $this->assertDatabaseHas('participations', [
            'utilisateur_id' => $moderateur->id,
            'salon_id' => $salon->id,
            'muet' => true,
        ]);

        // Un membre muet peut toujours acceder au salon
        $this->actingAs($membre);
        $this->get('/salon/' . $salon->code)->assertStatus(200);
    }
}
