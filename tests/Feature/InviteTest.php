<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class InviteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_acces_salon_public()
    {
        $this->withoutVite();

        // Connecter un invite
        $this->post('/invite', [
            'name' => 'InviteTest'
        ]);

        $utilisateur = User::where('name', 'InviteTest')
            ->where('est_invite', true)
            ->orderBy('id', 'desc')
            ->firstOrFail();

        $this->assertAuthenticatedAs($utilisateur);

        // Creer un salon public
        $salon = Salon::create([
            'nom' => 'Salon Public Test',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Rejoindre le salon
        $reponse = $this->post('/salon/'.$salon->code.'/rejoindre');

        $reponse->assertRedirect('/salon/'.$salon->code);

        // Verifier que l'invite est membre
        $this->assertDatabaseHas('participations', [
            'utilisateur_id' => $utilisateur->id,
            'salon_id' => $salon->id,
            'role' => 'MEMBRE'
        ]);

        // Verifier l'acces au salon
        $this->get('/salon/'.$salon->code)->assertStatus(200);
    }

    public function test_refus_salon_prive()
    {
        $invite = User::factory()->create([
            'est_invite' => true
        ]);

        $salon = Salon::create([
            'nom' => 'Salon Prive Test',
            'visibilite' => 'PRIVE',
            'mot_de_passe' => bcrypt('test1234'),
            'actif' => true
        ]);

        $this->actingAs($invite);

        // Essayer d'acceder au salon
        $reponse = $this->get('/salon/'.$salon->code);
        $reponse->assertStatus(403);

        // Essayer de rejoindre avec le bon mot de passe
        $reponse = $this->post('/salon/'.$salon->code.'/rejoindre', [
            'mot_de_passe' => 'test1234'
        ]);

        $reponse->assertStatus(403);
    }

    public function test_refus_invitation_privee()
    {
        $invite = User::factory()->create([
            'est_invite' => true
        ]);

        $salon = Salon::create([
            'nom' => 'Salon Prive Test',
            'visibilite' => 'PRIVE',
            'mot_de_passe' => bcrypt('test1234'),
            'actif' => true
        ]);

        $invitation = $salon->genererInvitation();

        $this->actingAs($invite);

        $url = '/invitation/'.$invitation->token;

        // Consulter l'invitation
        $this->get($url)->assertStatus(403);

        // Accepter l'invitation
        $this->post($url, [
            'mot_de_passe' => 'test1234'
        ])->assertStatus(403);

        // Verifier que l'invitation reste disponible
        $invitation->refresh();

        $this->assertFalse($invitation->utilisee);
    }

    public function test_refus_creation_salon()
    {
        $invite = User::factory()->create([
            'est_invite' => true
        ]);

        $this->actingAs($invite);

        // Essayer de creer un salon
        $reponse = $this->post('/salon', [
            'nom' => 'Salon Invite Test',
            'visibilite' => 'PUBLIC'
        ]);

        // Verifier que la creation est refusee
        $reponse->assertStatus(403);

        // Verifier que le salon n'existe pas
        $this->assertDatabaseMissing('salons', [
            'nom' => 'Salon Invite Test'
        ]);
    }

    public function test_refus_role_moderateur()
    {
        $admin = User::factory()->create();

        $invite = User::factory()->create([
            'est_invite' => true
        ]);

        $salon = Salon::create([
            'nom' => 'Salon Test Moderateur',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        // Ajouter les participants
        \App\Models\Participation::ajouterCreateur($admin->id, $salon->id);
        \App\Models\Participation::ajouterMembre($invite->id, $salon->id);

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Essayer de nommer l'invite moderateur
        $reponse = $this->post('/salon/'.$salon->code.'/moderateur/'.$invite->id);

        $reponse->assertStatus(403);

        // Verifier que l'invite reste membre
        $this->assertDatabaseHas('participations', [
            'utilisateur_id' => $invite->id,
            'salon_id' => $salon->id,
            'role' => 'MEMBRE'
        ]);
    }
}
