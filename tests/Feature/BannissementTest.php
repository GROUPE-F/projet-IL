<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class BannissementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_bannissement()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Bannissement',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($membre->id, $salon->id);

        $url = '/salon/' . $salon->code;

        // Un membre ne peut pas bannir
        $this->actingAs($membre);
        $this->post($url . '/bannir/' . $admin->id)->assertStatus(403);

        // Le membre peut acceder au salon
        $this->get($url)->assertStatus(200);

        // L'administrateur bannit le membre
        $this->actingAs($admin);
        $this->post($url . '/bannir/' . $membre->id)->assertStatus(200);

        // Verification dans la base
        $this->assertDatabaseHas('participations', [
            'utilisateur_id' => $membre->id,
            'salon_id' => $salon->id,
            'banni' => true,
        ]);

        // Le membre banni ne peut plus acceder
        $this->actingAs($membre);
        $this->get($url)->assertStatus(403);
        $this->post($url . '/rejoindre')->assertStatus(403);
    }
}
