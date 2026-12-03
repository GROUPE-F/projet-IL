<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use App\Models\Sanction;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class SanctionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sanction()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Sanction',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        $p = Participation::ajouterMembre($membre->id, $salon->id);

        $this->actingAs($admin);

        $url = '/salon/' . $salon->code . '/muet/' . $membre->id;

        // Appliquer la sanction
        $this->post($url)->assertStatus(200);

        $this->assertTrue($p->refresh()->muet);

        // Verifier son enregistrement
        $this->assertDatabaseHas('sanctions', [
            'type' => 'MUTE',
            'salon_id' => $salon->id,
            'utilisateur_id' => $membre->id,
            'auteur_id' => $admin->id,
            'date_fin' => null,
        ]);

        // Recuperer la sanction
        $s = Sanction::where('salon_id', $salon->id)->firstOrFail();

        // Lever la sanction
        $s->lever();

        $this->assertFalse($p->refresh()->muet);

        $this->assertNotNull($s->date_fin);
    }
}
