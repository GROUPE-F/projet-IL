<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class SauvegardeSalonTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sauvegarde_et_reprise()
    {
        $admin = User::factory()->create();
        $membre = User::factory()->create();

        // Creer un salon
        $salon = Salon::create([
            'nom' => 'Salon Test Sauvegarde',
            'visibilite' => 'PUBLIC',
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);
        Participation::ajouterMembre($membre->id, $salon->id);

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Sauvegarder le salon
        $this->post('/salon/'.$salon->code.'/sauvegarder')
            ->assertRedirect(route('home'));

        // Actualiser les donnees
        $salon->refresh();

        // Verifier la sauvegarde
        $this->assertFalse($salon->actif);
        $this->assertTrue($salon->sauvegarde);

        // Verifier que tous les participants sont absents
        $this->assertEquals(0, $salon->participations()
            ->where('present', true)->count());

        // Verifier que le salon est inaccessible
        $this->get('/salon/'.$salon->code)
            ->assertStatus(403);

        // Reprendre le salon
        $this->post('/salon/'.$salon->code.'/reprendre')
            ->assertRedirect('/salon/'.$salon->code);

        $salon->refresh();

        // Verifier la reprise
        $this->assertTrue($salon->actif);
        $this->assertFalse($salon->sauvegarde);

        // Verifier la presence de l'administrateur
        $this->assertDatabaseHas('participations', [
            'salon_id' => $salon->id,
            'utilisateur_id' => $admin->id,
            'present' => true,
            'role' => 'ADMIN'
        ]);

        // Le membre doit rejoindre le salon a nouveau
        $this->assertDatabaseHas('participations', [
            'salon_id' => $salon->id,
            'utilisateur_id' => $membre->id,
            'present' => false
        ]);

        // Verifier que le salon est accessible
        $this->get('/salon/'.$salon->code)
            ->assertStatus(200);
    }
}
