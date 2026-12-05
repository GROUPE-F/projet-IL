<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ParticipantsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_liste_participants()
    {
        $admin = User::factory()->create([
            'name' => 'Alice'
        ]);

        $membre = User::factory()->create([
            'name' => 'Bob'
        ]);

        $absent = User::factory()->create([
            'name' => 'Thomas'
        ]);

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Participants',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter les participants
        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($membre->id, $salon->id);
        Participation::ajouterMembre($absent->id, $salon->id);

        // Thomas quitte le salon
        $salon->retirerParticipant($absent->id);

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Recuperer la liste
        $reponse = $this->get('/salon/'.$salon->code.'/participants');

        $reponse->assertStatus(200);

        // Verifier le nombre de participants
        $reponse->assertJsonCount(2);

        // Verifier la presence de l'administrateur
        $reponse->assertJsonFragment([
            'pseudo' => 'Alice',
            'role' => 'ADMIN'
        ]);

        // Verifier la presence du membre
        $reponse->assertJsonFragment([
            'pseudo' => 'Bob',
            'role' => 'MEMBRE'
        ]);

        // Verifier que Thomas est absent
        $reponse->assertJsonMissing([
            'pseudo' => 'Thomas'
        ]);

        // Verifier que les emails sont caches
        $reponse->assertJsonMissingPath('0.email');
        $reponse->assertJsonMissingPath('1.email');

        // Verifier que les mots de passe sont caches
        $reponse->assertJsonMissingPath('0.password');
        $reponse->assertJsonMissingPath('1.password');
    }

    public function test_participants_sanctionnes()
    {
        $admin = User::factory()->create();

        $utilisateurBanni = User::factory()->create([
            'name' => 'Paul'
        ]);

        $utilisateurExclu = User::factory()->create([
            'name' => 'Lucas'
        ]);

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Sanctions',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter les participants
        Participation::ajouterCreateur($admin->id, $salon->id);

        Participation::ajouterMembre(
            $utilisateurBanni->id,
            $salon->id
        );

        Participation::ajouterMembre(
            $utilisateurExclu->id,
            $salon->id
        );

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Bannir Paul
        $this->post('/salon/'.$salon->code.'/bannir/'.$utilisateurBanni->id)
            ->assertStatus(200);

        // Exclure Lucas
        $this->post('/salon/'.$salon->code.'/exclure/'.$utilisateurExclu->id)
            ->assertStatus(200);

        // Recuperer la liste
        $reponse = $this->get('/salon/'.$salon->code.'/participants');

        $reponse->assertStatus(200);

        // Seul l'administrateur doit apparaitre
        $reponse->assertJsonCount(1);

        $reponse->assertJsonMissing([
            'pseudo' => 'Paul'
        ]);

        $reponse->assertJsonMissing([
            'pseudo' => 'Lucas'
        ]);
    }

    public function test_droits_acces_liste()
    {
        $admin = User::factory()->create();
        $utilisateur = User::factory()->create();

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Acces Liste',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        // Essayer sans etre connecte
        $this->get('/salon/'.$salon->code.'/participants')
            ->assertStatus(401);

        // Connecter un utilisateur
        $this->actingAs($utilisateur);

        // Essayer sans rejoindre le salon
        $this->get('/salon/'.$salon->code.'/participants')
            ->assertStatus(403);

        // Rejoindre le salon
        Participation::ajouterMembre(
            $utilisateur->id,
            $salon->id
        );

        // Consulter la liste
        $this->get('/salon/'.$salon->code.'/participants')
            ->assertStatus(200);

        // Quitter le salon
        $salon->retirerParticipant($utilisateur->id);

        // Essayer de consulter la liste
        $this->get('/salon/'.$salon->code.'/participants')
            ->assertStatus(403);
    }
}
