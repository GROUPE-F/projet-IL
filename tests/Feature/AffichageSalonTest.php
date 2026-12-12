<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class AffichageSalonTest extends TestCase
{
    use DatabaseTransactions;

    public function test_un_participant_peut_afficher_le_salon(): void
    {
        $this->withoutVite();

        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon de test',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($utilisateur->id, $salon->id);

        $this->actingAs($utilisateur)
            ->get('/salon/' . $salon->code, ['Accept' => 'text/html'])
            ->assertOk()
            ->assertViewIs('pages.salon')
            ->assertViewHas('salon');
    }

    public function test_reponse_json()
    {
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon de test',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($utilisateur->id, $salon->id);

        $this->actingAs($utilisateur)
            ->getJson('/salon/' . $salon->code)
            ->assertOk()
            ->assertJson(['code' => $salon->code]);
    }

    public function test_acces_non_participant_refuse()
    {
        $createur = User::factory()->create();
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon de test',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($createur->id, $salon->id);

        $this->actingAs($utilisateur)
            ->get('/salon/' . $salon->code, ['Accept' => 'text/html'])
            ->assertForbidden();
    }
}
