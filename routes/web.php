<?php

use App\Models\Salon;
use App\Http\Controllers\SalonController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ModerationController;
use App\Models\Participation;
use App\Models\Sanction;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

Route::view('/', 'pages.home')->name('home');

Route::get('/salon/{code}', [SalonController::class, 'afficher']);

Route::post('/salon/{code}/rejoindre', [SalonController::class, 'rejoindre']);

Route::post('/salon', [SalonController::class, 'creer']);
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


Route::post('/salon/{code}/moderateur/{id}', [ModerationController::class, 'nommerModerateur']);

Route::post('/salon/{code}/bannir/{id}', [ModerationController::class, 'bannir']);

Route::post('/salon/{code}/muet/{id}', [ModerationController::class, 'rendreMuet']);

Route::post('/salon/{code}/sanction/{id}/lever', [ModerationController::class, 'leverSanction']);

Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.submit');


// Page temporaire pour tester la connexion
Route::view('/login-test', 'auth.login-test')->name('login.test');




$route = Route::post('/register', [\App\Http\Controllers\AuthController::class, 'register']);

$route->middleware('throttle:5,1');

$route->name('register.submit');


// Page temporaire pour tester l'inscription
Route::view('/register-test', 'auth.register-test');


Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout'])
    ->name('logout');


Route::post('/salon/{code}/exclure/{id}', [ModerationController::class, 'exclure']);

Route::post('/salon/{code}/invitation', [InvitationController::class, 'generer']);

Route::get('/invitation/{token}', [InvitationController::class, 'afficher']);

Route::post('/invitation/{token}', [InvitationController::class, 'utiliser']);

Route::post('/invite', [\App\Http\Controllers\AuthController::class, 'connexionInvite'])
    ->middleware('throttle:5,1')
    ->name('invite.submit');

Route::view('/invite-test', 'auth.invite-test');


Route::post('/salon/{code}/quitter', [SalonController::class, 'quitter']);

Route::post('/salon/{code}/fermer', [SalonController::class, 'fermer']);

Route::get('/salon/{code}/participants', [SalonController::class, 'participants']);

Route::get('/salon/{code}/sanctions', [ModerationController::class, 'sanctions']);

Route::post('/salon/{code}/sauvegarder', [SalonController::class, 'sauvegarder']);

Route::post('/salon/{code}/reprendre', [SalonController::class, 'reprendre']);
