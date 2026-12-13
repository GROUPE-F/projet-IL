<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class VideoTest extends TestCase
{
    use DatabaseTransactions;

    private function creerSalon()
    {
        $admin = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Video',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        return [$admin, $salon];
    }

    // L'administrateur peut changer la video
    public function test_admin_peut_changer_video()
    {
        [$admin, $salon] = $this->creerSalon();

        $url = '/salon/'.$salon->code.'/video/source';

        $this->actingAs($admin);

        $this->postJson($url, [
            'video_id' => 'M7lc1UVf-VE'
        ])->assertOk();

        $this->getJson($url)->assertOk()
            ->assertJsonFragment([
                'video_id' => 'M7lc1UVf-VE'
            ]);
    }

    // Le moderateur peut changer la video
    public function test_moderateur_peut_changer_video()
    {
        [$admin, $salon] = $this->creerSalon();
        $moderateur = User::factory()->create();

        Participation::ajouterMembre($moderateur->id, $salon->id);

        $this->actingAs($admin);

        $this->post('/salon/'.$salon->code.'/moderateur/'.$moderateur->id)
            ->assertOk();

        $this->actingAs($moderateur);

        $this->postJson('/salon/'.$salon->code.'/video/source', [
            'video_id' => 'M7lc1UVf-VE'
        ])->assertOk();
    }

    // Le membre ne peut pas changer la video
    public function test_membre_ne_peut_pas_changer_video()
    {
        [$admin, $salon] = $this->creerSalon();
        $membre = User::factory()->create();

        Participation::ajouterMembre($membre->id, $salon->id);

        $this->actingAs($membre);

        $this->postJson('/salon/'.$salon->code.'/video/source', [
            'video_id' => 'M7lc1UVf-VE'
        ])->assertStatus(403);
    }

    // L'invite peut voir la video mais pas la changer
    public function test_invite_permissions_video()
    {
        [$admin, $salon] = $this->creerSalon();

        $url = '/salon/'.$salon->code.'/video/source';

        $this->actingAs($admin);

        $this->postJson($url, [
            'video_id' => 'M7lc1UVf-VE'
        ])->assertOk();

        $this->post('/logout');

        $this->post('/invite', [
            'name' => 'InviteVideo'
        ]);

        $this->assertAuthenticated();

        $this->post('/salon/'.$salon->code.'/rejoindre')
            ->assertRedirect('/salon/'.$salon->code);

        $this->getJson($url)->assertOk()
            ->assertJsonFragment([
                'video_id' => 'M7lc1UVf-VE'
            ]);

        $this->postJson($url, [
            'video_id' => 'jNQXAC9IVRw'
        ])->assertStatus(403);

        $this->getJson($url)->assertJsonFragment([
            'video_id' => 'M7lc1UVf-VE'
        ]);
    }

    // Une personne exterieure ne peut pas acceder a la video
    public function test_video_refusee_si_non_participant()
    {
        [$admin, $salon] = $this->creerSalon();
        $etranger = User::factory()->create();

        $this->actingAs($etranger);

        $url = '/salon/'.$salon->code.'/video/source';

        $this->getJson($url)->assertStatus(403);

        $this->postJson($url, [
            'video_id' => 'M7lc1UVf-VE'
        ])->assertStatus(403);
    }

    // Un identifiant YouTube invalide est refuse
    public function test_video_invalide()
    {
        [$admin, $salon] = $this->creerSalon();

        $this->actingAs($admin);

        $this->postJson('/salon/'.$salon->code.'/video/source', [
            'video_id' => 'invalide'
        ])->assertStatus(422);
    }
}
