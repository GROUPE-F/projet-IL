<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ConnexionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_connexion()
    {
        // Creer un utilisateur de test
        $utilisateur = User::factory()->create([
            'password' => '1234'
        ]);

        // Envoyer les identifiants
        $reponse = $this->post('/login', [
            'email' => $utilisateur->email,
            'password' => '1234'
        ]);

        // Verifier la redirection
        $reponse->assertRedirect(route('home'));

        // Verifier la connexion
        $this->assertAuthenticatedAs($utilisateur);
    }

    public function test_mot_de_passe_incorrect()
    {
        // Creer un utilisateur de test
        $utilisateur = User::factory()->create([
            'password' => '1234'
        ]);

        // Envoyer un mauvais mot de passe
        $reponse = $this->post('/login', [
            'email' => $utilisateur->email,
            'password' => '5678'
        ]);

        // Verifier le message d'erreur
        $reponse->assertSessionHasErrors('email');

        // Verifier que personne n'est connecte
        $this->assertGuest();
    }
}
