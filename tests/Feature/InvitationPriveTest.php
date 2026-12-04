<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class InvitationPriveTest extends TestCase
{
    use DatabaseTransactions;

    public function test_invitation_sans_acces_prive()
    {
        $admin = User::factory()->create();
        $moderateur = User::factory()->create();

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

        // Connecter le moderateur
        $this->actingAs($moderateur);

        // Refuser la generation sans autorisation
        $this->post('/salon/'.$salon->code.'/invitation')
            ->assertStatus(403);

        // Rejoindre le salon avec le bon mot de passe
        $this->post('/salon/'.$salon->code.'/rejoindre', [
            'mot_de_passe' => '12345678'
        ])->assertRedirect('/salon/'.$salon->code);

        // Autoriser la generation
        $this->post('/salon/'.$salon->code.'/invitation')
            ->assertStatus(200);
    }
}
