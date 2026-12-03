<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // Verifier les informations saisies
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Verifier les identifiants
        if (Auth::attempt($credentials)) {

            // Securiser la session
            $request->session()->regenerate();

            return redirect()->route('home');
        }

        // Identifiants incorrects
        return back()->withErrors([
            'email' => 'Email ou mot de passe incorrect.',
        ])->withInput($request->only('email'));
    }
}
