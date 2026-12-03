<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use App\Models\Sanction;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class LeveeSanctionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_levee_sanction()
    {
        // Creer deux utilisateurs
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Levee',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        $participant = Participation::ajouterMembre(
            $membre->id, $salon->id
        );

        // Mettre le membre en sourdine
        $this->actingAs($admin);

        $this->post('/salon/'.$salon->code.'/muet/'.$membre->id)
            ->assertStatus(200);

        $this->assertTrue($participant->refresh()->muet);

        // Recuperer la sanction
        $sanction = Sanction::where('salon_id', $salon->id)
            ->where('type', 'MUTE')
            ->firstOrFail();

        $url = '/salon/'.$salon->code.'/sanction/'.$sanction->id.'/lever';

        // Un membre ne peut pas lever sa sanction
        $this->actingAs($membre);
        $this->post($url)->assertStatus(403);

        // L'administrateur peut lever la sanction
        $this->actingAs($admin);
        $this->post($url)->assertStatus(200);

        // Verifier que le membre n'est plus muet
        $this->assertFalse($participant->refresh()->muet);

        // Verifier la date de fin
        $this->assertNotNull($sanction->refresh()->date_fin);

        // Impossible de lever deux fois la meme sanction
        $this->post($url)->assertStatus(409);
    }
}
