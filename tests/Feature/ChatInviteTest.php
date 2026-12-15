<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ChatInviteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_invite_peut_ecrire_en_salon_public()
    {
        $admin = User::factory()->create();
        $invite = User::factory()->create(['est_invite' => true]);

        $salon = Salon::create(['nom' => 'Public', 'visibilite' => 'PUBLIC', 'actif' => true]);
        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($invite->id, $salon->id);

        $this->actingAs($invite);
        $this->post('/salon/' . $salon->code . '/message', ['contenu' => 'salut'])
            ->assertStatus(200);
    }

    public function test_invite_refuse_en_salon_prive()
    {
        $admin = User::factory()->create();
        $invite = User::factory()->create(['est_invite' => true]);

        $salon = Salon::create(['nom' => 'Prive', 'visibilite' => 'PRIVE', 'actif' => true]);
        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($invite->id, $salon->id);

        $this->actingAs($invite);
        $this->post('/salon/' . $salon->code . '/message', ['contenu' => 'salut'])
            ->assertStatus(403);
    }
}
