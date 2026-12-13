<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\User;

class AuthController extends Controller
{
    // Connexion avec un compte
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['est_invite'] = false;

        if (Auth::attempt($credentials)) {

            $request->session()->regenerate();

            $tokenInvitation = $request->session()->pull('invitation_en_attente');

            if ($tokenInvitation) {
                return redirect('/invitation/' . $tokenInvitation);
            }

            return redirect()->route('home');
        }

        return back()->withErrors([
            'email' => 'Email ou mot de passe incorrect.',
        ])->withInput($request->only('email'));
    }

    // Inscription
    public function register(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $utilisateur = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'est_invite' => false
        ]);

        Auth::login($utilisateur);

        $request->session()->regenerate();

        $tokenInvitation = $request->session()->pull('invitation_en_attente');

        if ($tokenInvitation) {
            return redirect('/invitation/' . $tokenInvitation);
        }

        return redirect()->route('home');
    }

    // Connexion en tant qu'invite
    public function connexionInvite(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:50'],
        ]);

        // Generer un email et un mot de passe
        $email = Str::random(20).'@invite.invalid';
        $password = Str::random(64);

        // Creer un utilisateur invite
        $utilisateur = User::create([
            'name' => $request->name,
            'email' => $email,
            'password' => $password,
            'est_invite' => true
        ]);

        // Connecter l'invite
        Auth::login($utilisateur);

        $request->session()->regenerate();

        $tokenInvitation = $request->session()->pull('invitation_en_attente');

        if ($tokenInvitation) {
            return redirect('/invitation/' . $tokenInvitation);
        }

        return redirect()->route('home');
    }

    // Deconnexion
	public function logout(Request $request)
	{
		$utilisateur = Auth::user();

		if ($utilisateur) {
			\App\Models\Participation::where(
				'utilisateur_id',
				$utilisateur->id
			)->update([
				'present' => false
			]);
		}

		Auth::logout();

		$request->session()->invalidate();
		$request->session()->regenerateToken();

		return redirect()->route('home');
	}
}
