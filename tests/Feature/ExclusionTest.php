<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use App\Models\Sanction;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ExclusionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_exclusion()
    {
        // Creer deux utilisateurs
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Exclusion',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        $participant = Participation::ajouterMembre(
            $membre->id, $salon->id
        );

        $url = '/salon/'.$salon->code;

        // Un membre ne peut pas exclure
        $this->actingAs($membre);

        $reponse = $this->post($url.'/exclure/'.$admin->id);
        $reponse->assertStatus(403);

        // L'administrateur peut exclure
        $this->actingAs($admin);

        $reponse = $this->post($url.'/exclure/'.$membre->id);
        $reponse->assertStatus(200);

        // Verifier l'exclusion
        $participant->refresh();
        $this->assertTrue($participant->exclu);

        // Verifier l'enregistrement de la sanction
        $sanction = Sanction::where('salon_id', $salon->id)
            ->where('utilisateur_id', $membre->id)
            ->where('type', 'EXCLUSION')
            ->firstOrFail();

        $this->assertNull($sanction->date_fin);

        // Le membre exclu ne peut plus acceder au salon
        $this->actingAs($membre);

        $reponse = $this->get($url);
        $reponse->assertStatus(403);

        // Le membre rejoint a nouveau le salon
        $reponse = $this->post($url.'/rejoindre');
        $reponse->assertRedirect($url);

        // Verifier la levee de l'exclusion
        $participant->refresh();
        $this->assertFalse($participant->exclu);

        // Verifier la fin de la sanction
        $sanction->refresh();
        $this->assertNotNull($sanction->date_fin);

        // Le membre peut acceder au salon
        $reponse = $this->get($url);
        $reponse->assertStatus(200);
    }
}
