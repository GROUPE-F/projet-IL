<?php

use App\Models\Salon;
use App\Models\Participation;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SalonController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ModerationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;

Route::view('/', 'pages.home')->name('home'); // Page d'accueil
Route::view('/register', 'pages.register')->name('register.form'); // Page de formulaire d'inscription
Route::view('/login', 'pages.login')->name('login.form'); // Page de formulaire de connexion
Route::view('/create', 'pages.salons.create') // Page de formulaire de création d'un salon
    ->middleware('auth')
    ->name('salons.create.form');
Route::view('/join', 'pages.salons.join') // Page pour rejoindre un salon
    ->middleware('auth')
    ->name('salons.join.form');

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
Route::post('/salons/creer', [SalonController::class, 'creer'])
    ->middleware('auth')
    ->name('salons.create.submit');
Route::get('/salon/{code}', [SalonController::class, 'afficher']);
Route::post('/salon/{code}/rejoindre', [SalonController::class, 'rejoindre'])
    ->middleware('auth')
    ->name('salons.join.submit');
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
Route::post('/salon/{code}/membre/{id}', [ModerationController::class, 'retrograderMembre']);
Route::post('/salon/{code}/bannir/{id}', [ModerationController::class, 'bannir']);
Route::post('/salon/{code}/muet/{id}', [ModerationController::class, 'rendreMuet']);
Route::post('/salon/{code}/exclure/{id}', [ModerationController::class, 'exclure']);
Route::post('/salon/{code}/sanction/{id}/lever', [ModerationController::class, 'leverSanction']);
Route::get('/salon/{code}/sanctions', [ModerationController::class, 'sanctions']);

// Synchronisation de la video et chat
$verifierAcces = function (Request $request, string $code, bool $ecriture = false) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(401, 'Vous devez vous connecter.');
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        abort(403, 'Ce salon est fermé.');
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$participant || !$participant->present || $participant->banni || $participant->exclu) {
        abort(403, 'Action non autorisée.');
    }

    if ($salon->visibilite === 'PRIVE') {
        if ($utilisateur->est_invite
            || $request->session()->get('salon_' . $salon->id) !== $utilisateur->id) {
            abort(403, 'Accès au salon privé refusé.');
        }
    }

    if ($ecriture && $participant->muet) {
        abort(403, 'Vous êtes muet dans ce salon.');
    }

    return [$utilisateur, $salon, $participant];
};

Route::post('/salon/{code}/video', function (Request $request, $code) use ($verifierAcces) {

    $request->validate([
        'etat' => 'required|in:lecture,pause,seek',
        'position' => 'required|numeric|min:0',
    ]);

    [$utilisateur, $salon] = $verifierAcces($request, $code);

    $cle = 'salon.' . $salon->code . '.video';
    $ancien = Cache::get($cle, ['etat' => 'pause']);
    $etat = $request->etat === 'seek' ? $ancien['etat'] : $request->etat;

    Cache::put($cle, [
        'etat' => $etat,
        'position' => (float) $request->position,
        'maj' => now()->timestamp,
    ], now()->addHours(6));

    return response()->json(['ok' => true]);
});

Route::get('/salon/{code}/video', function (Request $request, $code) use ($verifierAcces) {

    [$utilisateur, $salon] = $verifierAcces($request, $code);

    $etat = Cache::get('salon.' . $salon->code . '.video', [
        'etat' => 'pause',
        'position' => 0,
        'maj' => now()->timestamp,
    ]);

    if ($etat['etat'] === 'lecture') {
        $etat['position'] += now()->timestamp - $etat['maj'];
    }

    return response()->json($etat);
});

Route::post('/salon/{code}/message', function (Request $request, $code) use ($verifierAcces) {

    $request->validate([
        'contenu' => 'required|string|max:255',
    ]);

    [$utilisateur, $salon] = $verifierAcces($request, $code, true);

    $message = \App\Models\Message::create([
        'salon_id' => $salon->id,
        'utilisateur_id' => $utilisateur->id,
        'contenu' => $request->contenu,
        'date_envoi' => now(),
    ]);

    return response()->json([
        'ok' => true,
        'id' => $message->id
    ]);
})->middleware('throttle:20,1');

Route::get('/salon/{code}/messages', function (Request $request, $code) use ($verifierAcces) {

    [$utilisateur, $salon] = $verifierAcces($request, $code);

    $messages = \App\Models\Message::where('salon_id', $salon->id)
        ->where('supprime', false)
        ->with('utilisateur:id,name')
        ->orderBy('id', 'desc')
        ->limit(50)
        ->get(['messages.id', 'messages.utilisateur_id', 'users.name as auteur', 'messages.contenu', 'messages.date_envoi'])
        ->reverse()
        ->values()
        ->map(function ($message) {
            return [
                'id' => $message->id,
                'utilisateur_id' => $message->utilisateur_id,
                'auteur' => $message->utilisateur?->name ?? 'Utilisateur',
                'contenu' => $message->contenu,
                'date_envoi' => $message->date_envoi,
            ];
        });

    return response()->json($messages);
});

Route::post('/salon/{code}/message/{id}/supprimer', function (Request $request, $code, $id) use ($verifierAcces) {

    [$utilisateur, $salon, $participant] = $verifierAcces($request, $code);

    // Seul l'administrateur peut supprimer un message
    if (!in_array($participant->role, ['ADMIN', 'MODERATEUR'], true)) {
        abort(403, 'Action réservée à la modération.');
    }

    // Vérifier que le message appartient bien à ce salon
    $message = \App\Models\Message::where('salon_id', $salon->id)
        ->where('id', $id)
        ->firstOrFail();

    // Suppression logique
    $message->supprime = true;
    $message->save();

    return response()->json(['ok' => true]);
});

// Changer la video YouTube du salon
Route::post('/salon/{code}/video/source', function (Request $request, $code) use ($verifierAcces) {

    [$utilisateur, $salon, $participant] = $verifierAcces($request, $code);

    if (!in_array($participant->role, ['ADMIN', 'MODERATEUR'])) {
        abort(403, 'Vous ne pouvez pas changer la video.');
    }

    $request->validate([
        'video_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{11}$/D'],
    ]);

    Cache::put(
        'salon.' . $salon->code . '.video.source',
        $request->video_id,
        now()->addHours(6)
    );

    // Reinitialiser la lecture pour la nouvelle video
    Cache::put('salon.' . $salon->code . '.video', [
        'etat' => 'pause',
        'position' => 0,
        'maj' => now()->timestamp,
    ], now()->addHours(6));

    return response()->json(['ok' => true]);
});

// Recuperer la video actuelle du salon
Route::get('/salon/{code}/video/source', function (Request $request, $code) use ($verifierAcces) {

    [$utilisateur, $salon] = $verifierAcces($request, $code);

    $video = Cache::get('salon.' . $salon->code . '.video.source');

    return response()->json([
        'video_id' => $video
    ]);
});
