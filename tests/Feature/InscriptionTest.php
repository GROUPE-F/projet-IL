<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class InscriptionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_inscription()
    {
        $reponse = $this->post('/register', [
            'name' => 'Utilisateur Test',
            'email' => 'nouveau@example.com',
            'password' => 'Test1234',
            'password_confirmation' => 'Test1234'
        ]);

        // Verifier la redirection
        $reponse->assertRedirect(route('home'));

        // Verifier la creation du compte
        $this->assertDatabaseHas('users', [
            'email' => 'nouveau@example.com'
        ]);

        // Verifier que l'utilisateur est connecte
        $utilisateur = User::where('email', 'nouveau@example.com')->first();

        $this->assertAuthenticatedAs($utilisateur);
    }

    public function test_email_existant()
    {
        $utilisateur = User::factory()->create();

        $reponse = $this->post('/register', [
            'name' => 'Autre utilisateur',
            'email' => $utilisateur->email,
            'password' => 'Test1234',
            'password_confirmation' => 'Test1234'
        ]);

        // Verifier le refus de l'inscription
        $reponse->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
