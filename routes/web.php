<?php

use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

Route::view('/', 'pages.home')->name('home');

Route::get('/salon/{code}', function (Request $request, $code) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        return response('Vous devez vous connecter.', 401);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        return response('Ce salon est fermé.', 403);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if ($participant && $participant->banni) {
        return response('Vous êtes banni de ce salon.', 403);
    }

    if ($salon->visibilite === 'PRIVE') {
        if ($request->session()->get('salon_' . $salon->id) !== $utilisateur->id) {
            return response('Mot de passe nécessaire.', 403);
        }
    }

    return $salon;
});

Route::post('/salon/{code}/rejoindre', function (Request $request, $code) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        return response('Vous devez vous connecter.', 401);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        return response('Ce salon est fermé.', 403);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if ($participant && $participant->banni) {
        return response('Vous êtes banni de ce salon.', 403);
    }

    if ($salon->visibilite === 'PRIVE') {

        $motDePasse = $request->post('mot_de_passe');

        if (!is_string($motDePasse) || $motDePasse === '') {
            return response('Mot de passe manquant.', 422);
        }

        if (!Hash::check($motDePasse, $salon->mot_de_passe)) {
            return response('Mot de passe incorrect.', 403);
        }
    }

    Participation::ajouterMembre($utilisateur->id, $salon->id);

    if ($salon->visibilite === 'PRIVE') {
        $request->session()->put('salon_' . $salon->id, $utilisateur->id);
    }

    return redirect('/salon/' . $salon->code);
});

Route::post('/salon', function (Request $request) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        return response('Vous devez vous connecter.', 401);
    }

    $request->validate([
        'nom' => 'required|string|max:255',
        'visibilite' => 'required',
    ]);

    if ($request->visibilite !== 'PUBLIC' && $request->visibilite !== 'PRIVE') {
        return response('Visibilité incorrecte.', 422);
    }

    $motDePasse = null;

    if ($request->visibilite === 'PRIVE') {

        $request->validate([
            'mot_de_passe' => 'required|string|max:72',
        ]);

        $motDePasse = Hash::make($request->mot_de_passe);
    }

    DB::beginTransaction();

    try {

        $salon = Salon::create([
            'nom' => $request->nom,
            'visibilite' => $request->visibilite,
            'mot_de_passe' => $motDePasse,
            'actif' => true,
        ]);

        Participation::ajouterCreateur($utilisateur->id, $salon->id);

        DB::commit();

    } catch (\Throwable $e) {

        DB::rollBack();

        throw $e;
    }

    return $salon;
});

Route::post('/salon/{code}/video', function (Request $request, $code) {

    $request->validate([
        'etat' => 'required|in:lecture,pause,seek',
        'position' => 'required|numeric|min:0',
    ]);

    $salon = Salon::where('code', $code)->firstOrFail();
    $utilisateur = $request->user();

    if (!$utilisateur) {
        return response('Vous devez vous connecter.', 401);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$participant || $participant->banni) {
        return response('Action non autorisée.', 403);
    }

    $cle = 'salon.' . $salon->code . '.video';
    $ancien = Cache::get($cle, ['etat' => 'pause']);
    $etat = $request->etat === 'seek' ? $ancien['etat'] : $request->etat;

    Cache::put($cle, [
        'etat' => $etat,
        'position' => (float) $request->position,
        'maj' => now()->timestamp,
    ], now()->addHours(6));

    event(new \App\Events\VideoStateChanged(
        $salon->code,
        $request->etat,
        (float) $request->position
    ));

    return response()->json(['ok' => true]);
});


Route::post('/salon/{code}/moderateur/{id}', function (Request $request, $code, $id) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        return response('Vous devez vous connecter.', 401);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        return response('Ce salon est fermé.', 403);
    }

    $admin = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$admin || $admin->role !== 'ADMIN' || $admin->banni) {
        return response('Action non autorisée.', 403);
    }

    $membre = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $id)
        ->firstOrFail();

    if ($membre->role !== 'MEMBRE' || $membre->banni) {
        return response('Action impossible.', 403);
    }

    $membre->role = 'MODERATEUR';
    $membre->save();

    return $membre;
});

Route::post('/salon/{code}/bannir/{id}', function (Request $request, $code, $id) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        return response('Vous devez vous connecter.', 401);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        return response('Ce salon est fermé.', 403);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$participant || $participant->banni) {
        return response('Action non autorisée.', 403);
    }

    if ($participant->role !== 'ADMIN' && $participant->role !== 'MODERATEUR') {
        return response('Action non autorisée.', 403);
    }

    $membre = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $id)
        ->firstOrFail();

    if ($membre->role === 'ADMIN') {
        return response('Impossible de bannir un administrateur.', 403);
    }

    if ($participant->role === 'MODERATEUR' && $membre->role !== 'MEMBRE') {
        return response('Action non autorisée.', 403);
    }

    $membre->banni = true;
    $membre->save();

    return 'Participant banni.';
});

Route::get('/salon/{code}/video', function ($code) {

    $salon = Salon::where('code', $code)->firstOrFail();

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

Route::post('/salon/{code}/message', function (Request $request, $code) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        return response('Vous devez vous connecter.', 401);
    }

    $request->validate([
        'contenu' => 'required|string|max:255',
    ]);

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        return response('Ce salon est fermé.', 403);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$participant || $participant->banni) {
        return response('Action non autorisée.', 403);
    }

    if ($participant->muet) {
        return response('Vous êtes muet dans ce salon.', 403);
    }

    $message = \App\Models\Message::create([
        'salon_id' => $salon->id,
        'utilisateur_id' => $utilisateur->id,
        'contenu' => $request->contenu,
        'date_envoi' => now(),
    ]);

    event(new \App\Events\MessageSent(
        $message,
        $salon->code,
        $utilisateur->name ?? 'Anonyme'
    ));

    return response()->json(['ok' => true, 'id' => $message->id]);
});

Route::get('/salon/{code}/messages', function (Request $request, $code) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        return response('Vous devez vous connecter.', 401);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$participant || $participant->banni) {
        return response('Action non autorisée.', 403);
    }

    $messages = \App\Models\Message::where('salon_id', $salon->id)
        ->where('supprime', false)
        ->orderBy('id', 'desc')
        ->limit(50)
        ->get(['id', 'utilisateur_id', 'contenu', 'date_envoi'])
        ->reverse()
        ->values();

    return response()->json($messages);
});
