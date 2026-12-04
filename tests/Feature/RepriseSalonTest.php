<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class RepriseSalonTest extends TestCase
{
    use DatabaseTransactions;

    public function test_refus_reprise_salon_ferme()
    {
        $admin = User::factory()->create();

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Fermeture',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        $this->actingAs($admin);

        // Fermer definitivement le salon
        $this->post('/salon/'.$salon->code.'/fermer')
            ->assertRedirect(route('home'));

        // Essayer de reprendre le salon
        $this->post('/salon/'.$salon->code.'/reprendre')
            ->assertStatus(403);

        // Verifier que le salon reste ferme
        $salon->refresh();

        $this->assertFalse($salon->actif);
        $this->assertFalse($salon->sauvegarde);
    }
}
