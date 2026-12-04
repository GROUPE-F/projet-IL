<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class QuitterSalonTest extends TestCase
{
    use DatabaseTransactions;

    public function test_quitter_et_rejoindre()
    {
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Depart',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter le participant
        $participant = Participation::ajouterMembre(
            $utilisateur->id,
            $salon->id
        );

        $this->actingAs($utilisateur);

        // Quitter le salon
        $reponse = $this->post('/salon/'.$salon->code.'/quitter');

        $reponse->assertRedirect(route('home'));

        // Verifier que le participant est absent
        $participant->refresh();

        $this->assertFalse($participant->present);

        // Essayer d'acceder directement au salon
        $this->get('/salon/'.$salon->code)->assertStatus(403);

        // Rejoindre le salon
        $reponse = $this->post('/salon/'.$salon->code.'/rejoindre');

        $reponse->assertRedirect('/salon/'.$salon->code);

        // Verifier que le participant est de nouveau present
        $participant->refresh();

        $this->assertTrue($participant->present);

        // Verifier que son role est conserve
        $this->assertEquals('MEMBRE', $participant->role);

        // Verifier que le salon est accessible
        $this->get('/salon/'.$salon->code)->assertStatus(200);
    }

    public function test_conservation_bannissement()
    {
        $admin = User::factory()->create();
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Bannissement',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter les participants
        Participation::ajouterCreateur($admin->id, $salon->id);

        $participant = Participation::ajouterMembre(
            $utilisateur->id,
            $salon->id
        );

        // Bannir le participant
        $this->actingAs($admin);

        $reponse = $this->post('/salon/'.$salon->code.'/bannir/'.$utilisateur->id);

        $reponse->assertStatus(200);

        // Connecter le participant banni
        $this->actingAs($utilisateur);

        // Quitter le salon
        $this->post('/salon/'.$salon->code.'/quitter')
            ->assertRedirect(route('home'));

        $participant->refresh();

        // Verifier que le bannissement est conserve
        $this->assertTrue($participant->banni);
        $this->assertFalse($participant->present);

        // Essayer de rejoindre le salon
        $this->post('/salon/'.$salon->code.'/rejoindre')
            ->assertStatus(403);
    }

    public function test_conservation_muet()
    {
        $admin = User::factory()->create();
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Muet',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter les participants
        Participation::ajouterCreateur($admin->id, $salon->id);

        $participant = Participation::ajouterMembre(
            $utilisateur->id,
            $salon->id
        );

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Mettre le participant en sourdine
        $reponse = $this->post('/salon/'.$salon->code.'/muet/'.$utilisateur->id);

        $reponse->assertStatus(200);

        // Connecter le participant
        $this->actingAs($utilisateur);

        // Quitter le salon
        $this->post('/salon/'.$salon->code.'/quitter')
            ->assertRedirect(route('home'));

        // Rejoindre le salon
        $this->post('/salon/'.$salon->code.'/rejoindre')
            ->assertRedirect('/salon/'.$salon->code);

        // Recuperer les nouvelles informations
        $participant->refresh();

        // Verifier que le participant est present
        $this->assertTrue($participant->present);

        // Verifier que la sanction est conservee
        $this->assertTrue($participant->muet);
    }

    public function test_depart_administrateur()
    {
        $admin = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Admin',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter le createur
        $participant = Participation::ajouterCreateur(
            $admin->id,
            $salon->id
        );

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Essayer de quitter le salon
        $reponse = $this->post('/salon/'.$salon->code.'/quitter');

        // Verifier que le depart est refuse
        $reponse->assertStatus(403);

        $participant->refresh();

        // Verifier que l'administrateur reste present
        $this->assertTrue($participant->present);

        // Verifier que le salon reste actif
        $salon->refresh();

        $this->assertTrue($salon->actif);
    }

    public function test_moderateur_absent()
    {
        $moderateur = User::factory()->create();
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Moderateur Absent',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter le moderateur
        $participant = Participation::ajouterMembre(
            $moderateur->id,
            $salon->id
        );

        $participant->changerRole('MODERATEUR');

        // Ajouter un membre
        $membre = Participation::ajouterMembre(
            $utilisateur->id,
            $salon->id
        );

        // Connecter le moderateur
        $this->actingAs($moderateur);

        // Quitter le salon
        $this->post('/salon/'.$salon->code.'/quitter')
            ->assertRedirect(route('home'));

        // Essayer de rendre le membre muet
        $reponse = $this->post('/salon/'.$salon->code.'/muet/'.$utilisateur->id);

        $reponse->assertStatus(403);

        // Verifier que le membre n'est pas muet
        $membre->refresh();

        $this->assertFalse($membre->muet);

        // Rejoindre le salon
        $this->post('/salon/'.$salon->code.'/rejoindre')
            ->assertRedirect('/salon/'.$salon->code);

        // Verifier que le moderateur retrouve ses droits
        $participant->refresh();

        $this->assertTrue($participant->peutModerer());
    }
}
