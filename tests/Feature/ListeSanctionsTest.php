<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Sanction;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ListeSanctionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_liste_sanctions()
    {
        $admin = User::factory()->create();

        $membre = User::factory()->create([
            'name' => 'Paul'
        ]);

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Sanctions',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter les participants
        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($membre->id, $salon->id);

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Bannir le membre
        $this->post('/salon/'.$salon->code.'/bannir/'.$membre->id)
            ->assertStatus(200);

        // Recuperer la liste des sanctions
        $reponse = $this->get('/salon/'.$salon->code.'/sanctions');

        $reponse->assertStatus(200);
        $reponse->assertJsonCount(1);

        $reponse->assertJsonFragment([
            'pseudo' => 'Paul',
            'type' => 'BANNISSEMENT'
        ]);

        // Recuperer la sanction
        $sanction = Sanction::where('salon_id', $salon->id)
            ->where('utilisateur_id', $membre->id)
            ->firstOrFail();

        // Lever la sanction
        $this->post('/salon/'.$salon->code.'/sanction/'.$sanction->id.'/lever')
            ->assertStatus(200);

        // Verifier que la liste est vide
        $reponse = $this->get('/salon/'.$salon->code.'/sanctions');

        $reponse->assertStatus(200);
        $reponse->assertJsonCount(0);
    }

    public function test_refus_membre()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Droits',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter les participants
        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($membre->id, $salon->id);

        // Essayer sans etre connecte
        $this->get('/salon/'.$salon->code.'/sanctions')
            ->assertStatus(401);

        // Connecter le membre
        $this->actingAs($membre);

        // Essayer de consulter les sanctions
        $this->get('/salon/'.$salon->code.'/sanctions')
            ->assertStatus(403);

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Verifier que l'administrateur a le droit
        $this->get('/salon/'.$salon->code.'/sanctions')
            ->assertStatus(200);
    }

    public function test_droits_moderateur()
    {
        $admin = User::factory()->create();
        $moderateur = User::factory()->create();

        $autreModerateur = User::factory()->create([
            'name' => 'Lucas'
        ]);

        $membre = User::factory()->create([
            'name' => 'Paul'
        ]);

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Moderation',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter les participants
        Participation::ajouterCreateur($admin->id, $salon->id);

        $participant = Participation::ajouterMembre(
            $moderateur->id,
            $salon->id
        );

        $participant->changerRole('MODERATEUR');

        $participant2 = Participation::ajouterMembre(
            $autreModerateur->id,
            $salon->id
        );

        $participant2->changerRole('MODERATEUR');

        Participation::ajouterMembre($membre->id, $salon->id);

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Sanctionner le membre
        $this->post('/salon/'.$salon->code.'/muet/'.$membre->id)
            ->assertStatus(200);

        // Sanctionner l'autre moderateur
        $this->post('/salon/'.$salon->code.'/muet/'.$autreModerateur->id)
            ->assertStatus(200);

        // Connecter le moderateur
        $this->actingAs($moderateur);

        // Recuperer la liste des sanctions
        $reponse = $this->get('/salon/'.$salon->code.'/sanctions');

        $reponse->assertStatus(200);

        // Verifier qu'une seule sanction apparait
        $reponse->assertJsonCount(1);

        // La sanction du membre est visible
        $reponse->assertJsonFragment([
            'pseudo' => 'Paul'
        ]);

        // La sanction du moderateur est cachee
        $reponse->assertJsonMissing([
            'pseudo' => 'Lucas'
        ]);
    }
}
