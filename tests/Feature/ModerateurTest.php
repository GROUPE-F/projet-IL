<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ModerateurTest extends TestCase
{
    use DatabaseTransactions;

    public function test_nomination_moderateur()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Moderateur',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($membre->id, $salon->id);

        $url = '/salon/' . $salon->code . '/moderateur/' . $membre->id;

        // Un membre ne peut pas nommer un moderateur
        $this->actingAs($membre);
        $this->post($url)->assertStatus(403);

        $this->assertDatabaseHas('participations', [
            'utilisateur_id' => $membre->id,
            'salon_id' => $salon->id,
            'role' => 'MEMBRE',
        ]);

        // Un administrateur peut nommer un moderateur
        $this->actingAs($admin);
        $this->post($url)->assertStatus(200);

        $this->assertDatabaseHas('participations', [
            'utilisateur_id' => $membre->id,
            'salon_id' => $salon->id,
            'role' => 'MODERATEUR',
        ]);
    }
}
