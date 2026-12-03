<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class DeconnexionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_deconnexion()
    {
        // Creer un utilisateur
        $utilisateur = User::factory()->create();

        // Connecter l'utilisateur
        $this->actingAs($utilisateur);

        // Verifier qu'il est connecte
        $this->assertAuthenticated();

        // Deconnecter l'utilisateur
        $reponse = $this->post('/logout');

        // Verifier la redirection
        $reponse->assertRedirect(route('home'));

        // Verifier qu'il est deconnecte
        $this->assertGuest();
    }
}
