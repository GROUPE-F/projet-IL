<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class RepriseSalonPriveTest extends TestCase
{
    use DatabaseTransactions;

    public function test_reprise_salon_prive()
    {
        $admin = User::factory()->create();

        // Creer un salon prive
        $salon = Salon::create([
            'nom' => 'Salon Prive Test',
            'visibilite' => 'PRIVE',
            'mot_de_passe' => Hash::make('12345678'),
            'actif' => true
        ]);

        Participation::ajouterCreateur($admin->id, $salon->id);

        // Connecter l'administrateur
        $this->actingAs($admin);

        // Sauvegarder le salon
        $this->post('/salon/'.$salon->code.'/sauvegarder')
            ->assertRedirect(route('home'));

        // Reprendre le salon
        $this->post('/salon/'.$salon->code.'/reprendre')
            ->assertRedirect('/salon/'.$salon->code);

        // Verifier que le salon est actif
        $salon->refresh();

        $this->assertTrue($salon->actif);
        $this->assertFalse($salon->sauvegarde);

        // Verifier que le salon reste prive
        $this->assertEquals('PRIVE', $salon->visibilite);

        // Verifier que le mot de passe est conserve
        $this->assertTrue(Hash::check(
            '12345678', $salon->mot_de_passe
        ));

        // Verifier l'acces de l'administrateur
        $this->get('/salon/'.$salon->code)
            ->assertStatus(200);
    }
}
