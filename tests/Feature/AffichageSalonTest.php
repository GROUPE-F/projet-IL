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
        $utilisateur = User::factory()->create();

        $salon = Salon::create([
            'nom' => 'Salon de test',
            'visibilite' => 'PUBLIC',
            'actif' => true,
        ]);

        Participation::ajouterCreateur($utilisateur->id, $salon->id);

        $this->actingAs($utilisateur)
            ->get('/salon/' . $salon->code)
            ->assertOk()
            ->assertViewIs('salon')
            ->assertViewHas('salon');
    }
}