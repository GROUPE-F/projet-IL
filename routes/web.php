<?php

use App\Models\Salon;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SalonController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ModerationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Page d'accueil
Route::view('/', 'pages.home')->name('home');

// Authentification
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.submit');

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('register.submit');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

Route::post('/invite', [AuthController::class, 'connexionInvite'])
    ->middleware('throttle:5,1')
    ->name('invite.submit');

// Pages temporaires de test
Route::view('/login-test', 'auth.login-test')->name('login.test');
Route::view('/register-test', 'auth.register-test');
Route::view('/invite-test', 'auth.invite-test');

// Gestion des salons
Route::post('/salon', [SalonController::class, 'creer']);
Route::get('/salon/{code}', [SalonController::class, 'afficher']);
Route::post('/salon/{code}/rejoindre', [SalonController::class, 'rejoindre']);
Route::post('/salon/{code}/quitter', [SalonController::class, 'quitter']);
Route::post('/salon/{code}/fermer', [SalonController::class, 'fermer']);
Route::get('/salon/{code}/participants', [SalonController::class, 'participants']);
Route::post('/salon/{code}/sauvegarder', [SalonController::class, 'sauvegarder']);
Route::post('/salon/{code}/reprendre', [SalonController::class, 'reprendre']);

// Gestion des invitations
Route::post('/salon/{code}/invitation', [InvitationController::class, 'generer']);
Route::get('/invitation/{token}', [InvitationController::class, 'afficher']);
Route::post('/invitation/{token}', [InvitationController::class, 'utiliser']);

// Gestion de la moderation
Route::post('/salon/{code}/moderateur/{id}', [ModerationController::class, 'nommerModerateur']);
Route::post('/salon/{code}/bannir/{id}', [ModerationController::class, 'bannir']);
Route::post('/salon/{code}/muet/{id}', [ModerationController::class, 'rendreMuet']);
Route::post('/salon/{code}/exclure/{id}', [ModerationController::class, 'exclure']);
Route::post('/salon/{code}/sanction/{id}/lever', [ModerationController::class, 'leverSanction']);
Route::get('/salon/{code}/sanctions', [ModerationController::class, 'sanctions']);

// Synchronisation de la video
Route::post('/salon/{code}/video', function (Request $request, $code) {

    $request->validate([
        'etat' => 'required|in:lecture,pause',
        'position' => 'required|numeric|min:0',
    ]);

    $salon = Salon::where('code', $code)->firstOrFail();

    event(new \App\Events\VideoStateChanged(
        $salon->code,
        $request->etat,
        (float) $request->position
    ));

    return response()->json(['ok' => true]);
});
