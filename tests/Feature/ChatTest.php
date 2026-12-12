<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Message;
use App\Models\Participation;
use App\Events\MessageSent;
use App\Events\VideoStateChanged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ChatTest extends TestCase
{
    use DatabaseTransactions;

    private function creerSalon()
    {
        $admin = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon Test Chat',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        return [$admin, $salon];
    }

    public function test_message_non_connecte()
    {
        [$admin, $salon] = $this->creerSalon();

        $this->post('/salon/' . $salon->code . '/message', ['contenu' => 'salut'])
            ->assertStatus(401);
    }

    public function test_message_refuse_si_pas_participant()
    {
        [$admin, $salon] = $this->creerSalon();
        $etranger = User::factory()->create();

        $this->actingAs($etranger);
        $this->post('/salon/' . $salon->code . '/message', ['contenu' => 'salut'])
            ->assertStatus(403);
    }

    public function test_message_refuse_si_banni_ou_exclu_ou_muet()
    {
        [$admin, $salon] = $this->creerSalon();

        $banni = User::factory()->create();
        $exclu = User::factory()->create();
        $muet = User::factory()->create();

        Participation::ajouterMembre($banni->id, $salon->id);
        Participation::ajouterMembre($exclu->id, $salon->id);
        Participation::ajouterMembre($muet->id, $salon->id);

        Participation::where('utilisateur_id', $banni->id)->where('salon_id', $salon->id)->update(['banni' => true]);
        Participation::where('utilisateur_id', $exclu->id)->where('salon_id', $salon->id)->update(['exclu' => true]);
        Participation::where('utilisateur_id', $muet->id)->where('salon_id', $salon->id)->update(['muet' => true]);

        $url = '/salon/' . $salon->code . '/message';

        $this->actingAs($banni);
        $this->post($url, ['contenu' => 'salut'])->assertStatus(403);

        $this->actingAs($exclu);
        $this->post($url, ['contenu' => 'salut'])->assertStatus(403);

        $this->actingAs($muet);
        $this->post($url, ['contenu' => 'salut'])->assertStatus(403);
    }

    public function test_message_valide_declenche_evenement()
    {
        Event::fake([MessageSent::class]);

        [$admin, $salon] = $this->creerSalon();
        $membre = User::factory()->create();
        Participation::ajouterMembre($membre->id, $salon->id);

        $this->actingAs($membre);
        $this->post('/salon/' . $salon->code . '/message', ['contenu' => 'bonjour'])
            ->assertStatus(200);

        $this->assertDatabaseHas('messages', [
            'salon_id' => $salon->id,
            'utilisateur_id' => $membre->id,
            'contenu' => 'bonjour',
        ]);

        Event::assertDispatched(MessageSent::class);
    }

    public function test_message_trop_long_refuse()
    {
        [$admin, $salon] = $this->creerSalon();

        $this->actingAs($admin);
        $this->post('/salon/' . $salon->code . '/message', ['contenu' => str_repeat('a', 256)])
            ->assertStatus(302);

        $this->assertDatabaseMissing('messages', ['salon_id' => $salon->id]);
    }

    public function test_historique_des_messages()
    {
        [$admin, $salon] = $this->creerSalon();

        Message::create(['salon_id' => $salon->id, 'utilisateur_id' => $admin->id, 'contenu' => 'un', 'date_envoi' => now()]);
        Message::create(['salon_id' => $salon->id, 'utilisateur_id' => $admin->id, 'contenu' => 'deux', 'date_envoi' => now()]);

        $this->actingAs($admin);
        $reponse = $this->get('/salon/' . $salon->code . '/messages');

        $reponse->assertStatus(200);
        $reponse->assertJsonCount(2);
        $reponse->assertJsonFragment(['contenu' => 'deux']);
    }

    public function test_video_pause_puis_etat_courant()
    {
        Event::fake([VideoStateChanged::class]);
        Cache::flush();

        [$admin, $salon] = $this->creerSalon();

        $this->actingAs($admin);

        $this->post('/salon/' . $salon->code . '/video', ['etat' => 'pause', 'position' => 42])
            ->assertStatus(200);

        Event::assertDispatched(VideoStateChanged::class);

        $this->get('/salon/' . $salon->code . '/video')
            ->assertStatus(200)
            ->assertJsonFragment(['etat' => 'pause', 'position' => 42]);
    }

    public function test_video_refusee_si_non_participant()
    {
        [$admin, $salon] = $this->creerSalon();
        $etranger = User::factory()->create();

        $this->actingAs($etranger);
        $this->post('/salon/' . $salon->code . '/video', ['etat' => 'pause', 'position' => 1])
            ->assertStatus(403);
        $this->get('/salon/' . $salon->code . '/video')->assertStatus(403);
    }

    public function test_invite_peut_envoyer_message()
    {
        Event::fake([MessageSent::class]);

        [$admin, $salon] = $this->creerSalon();

        // Connexion avec uniquement un pseudo
        $this->post('/invite', [
            'name' => 'InviteChat'
        ]);

        $this->assertAuthenticated();

        // Rejoindre le salon public
        $this->post('/salon/'.$salon->code.'/rejoindre')
            ->assertRedirect('/salon/'.$salon->code);

        // Envoyer un message
        $this->postJson('/salon/'.$salon->code.'/message', [
            'contenu' => 'Bonjour tout le monde'
        ])->assertOk();

        // Verifier le message et le pseudo
        $this->getJson('/salon/'.$salon->code.'/messages')
            ->assertOk()
            ->assertJsonFragment([
                'auteur' => 'InviteChat',
                'contenu' => 'Bonjour tout le monde'
            ]);
    }
}
