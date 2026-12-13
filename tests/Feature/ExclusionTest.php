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

    public function test_exclusion_expire_apres_la_duree_prevue()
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
            $membre->id,
            $salon->id
        );

        $url = '/salon/'.$salon->code;

        // Un membre ne peut pas exclure
        $this->actingAs($membre);

        $reponse = $this->post($url.'/exclure/'.$admin->id, [
            'duree_minutes' => 5,
        ]);

        $reponse->assertStatus(403);

        // L'administrateur exclut le membre pendant 5 minutes
        $this->actingAs($admin);

        $dateAvantExclusion = now();

        $reponse = $this->post($url.'/exclure/'.$membre->id, [
            'duree_minutes' => 5,
            'motif' => 'Test exclusion temporaire',
        ]);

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
        $this->assertEquals(
            'Test exclusion temporaire',
            $sanction->motif
        );
        $dateApresExclusion = now();

        $this->assertTrue(
        $sanction->date_expiration->greaterThanOrEqualTo(
            $dateAvantExclusion->copy()->addMinutes(5)
        )
        );

        $this->assertTrue(
        $sanction->date_expiration->lessThanOrEqualTo(
            $dateApresExclusion->copy()->addMinutes(5)
        )
        );
        
        // Le membre exclu ne peut plus acceder au salon
        $this->actingAs($membre);

        $reponse = $this->get($url);
        $reponse->assertStatus(403);

        // Il ne peut pas rejoindre avant la fin des 5 minutes
        $reponse = $this->post($url.'/rejoindre');
        $reponse->assertStatus(403);

        $participant->refresh();
        $this->assertTrue($participant->exclu);

        $sanction->refresh();
        $this->assertNull($sanction->date_fin);

        // Avancer le temps au-dela de la date d'expiration
        $this->travel(6)->minutes();

        // Le membre peut maintenant rejoindre le salon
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
