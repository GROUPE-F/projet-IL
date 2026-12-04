<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use App\Models\Sanction;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ModerationPriveTest extends TestCase
{
    use DatabaseTransactions;

    public function test_moderation_sans_acces_prive()
    {
        $admin = User::factory()->create();
        $moderateur = User::factory()->create();
        $membre = User::factory()->create();

        // Creer un salon prive
        $salon = Salon::create([
            'nom' => 'Salon Prive Test',
            'visibilite' => 'PRIVE',
            'mot_de_passe' => Hash::make('12345678'),
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        $participant = Participation::ajouterMembre(
            $moderateur->id,
            $salon->id
        );

        $participant->changerRole('MODERATEUR');

        Participation::ajouterMembre($membre->id, $salon->id);

        // Connecter le moderateur
        $this->actingAs($moderateur);

        // Verifier les actions sans autorisation
        $this->post('/salon/'.$salon->code.'/bannir/'.$membre->id)
            ->assertStatus(403);

        $this->post('/salon/'.$salon->code.'/muet/'.$membre->id)
            ->assertStatus(403);

        $this->post('/salon/'.$salon->code.'/exclure/'.$membre->id)
            ->assertStatus(403);

        $this->get('/salon/'.$salon->code.'/sanctions')
            ->assertStatus(403);

        // Rejoindre le salon avec le bon mot de passe
        $this->post('/salon/'.$salon->code.'/rejoindre', [
            'mot_de_passe' => '12345678'
        ])->assertRedirect('/salon/'.$salon->code);

        // Verifier que la moderation est autorisee
        $this->post('/salon/'.$salon->code.'/muet/'.$membre->id)
            ->assertStatus(200);

        $this->get('/salon/'.$salon->code.'/sanctions')
            ->assertStatus(200);

        // Recuperer la sanction
        $sanction = Sanction::where('salon_id', $salon->id)
            ->where('utilisateur_id', $membre->id)
            ->where('type', 'MUTE')
            ->firstOrFail();

        // Supprimer l'autorisation privee
        $this->withSession([
            'salon_'.$salon->id => null
        ]);

        // Refuser la levee de sanction
        $this->post('/salon/'.$salon->code.'/sanction/'.$sanction->id.'/lever')
            ->assertStatus(403);

        // Rejoindre a nouveau le salon
        $this->post('/salon/'.$salon->code.'/rejoindre', [
            'mot_de_passe' => '12345678'
        ])->assertRedirect('/salon/'.$salon->code);

        // Autoriser la levee de sanction
        $this->post('/salon/'.$salon->code.'/sanction/'.$sanction->id.'/lever')
            ->assertStatus(200);
    }
}
