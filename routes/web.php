<?php

use App\Models\Salon;
use App\Models\Participation;
use App\Models\Sanction;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

Route::view('/', 'pages.home')->name('home');

Route::get('/salon/{code}', function (Request $request, $code) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        return response('Vous devez vous connecter.', 401);
    }

    $salon = Salon::where('code', $code)->firstOrFail();
    if ($utilisateur->est_invite && $salon->visibilite === "PRIVE") {
        return response("Un invite ne peut pas acceder a un salon prive.", 403);
    }

    if (!$salon->actif) {
        return response('Ce salon est fermé.', 403);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if ($participant && $participant->banni) {
        return response('Vous êtes banni de ce salon.', 403);
    }

    if ($participant && $participant->exclu) {
        return response('Vous êtes exclu de ce salon.', 403);
    }

    // Verifier si le participant a quitte le salon
    if ($participant && !$participant->present) {
        return response("Vous devez rejoindre le salon.", 403);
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
    if ($utilisateur->est_invite && $salon->visibilite === "PRIVE") {
        return response("Un invite ne peut pas acceder a un salon prive.", 403);
    }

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

    // Lever l'exclusion si le participant revient
    if ($participant && $participant->exclu) {

        $sanction = Sanction::where('salon_id', $salon->id)
            ->where('utilisateur_id', $utilisateur->id)
            ->where('type', 'EXCLUSION')
            ->whereNull('date_fin')
            ->firstOrFail();

        $sanction->lever();
    }

    $salon->ajouterParticipant($utilisateur->id);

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

    if ($utilisateur->est_invite) {
        return response("Un invite ne peut pas creer de salon.", 403);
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

    if (!$admin || $admin->role !== 'ADMIN' || $admin->banni || $admin->exclu) {
        return response('Action non autorisée.', 403);
    }

    $membre = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $id)
        ->firstOrFail();

    if ($membre->role !== 'MEMBRE' || $membre->banni || $membre->exclu) {
        return response('Action impossible.', 403);
    }

    if ($membre->utilisateur->est_invite) {
        return response("Un invite ne peut pas devenir moderateur.", 403);
    }

    $membre->changerRole('MODERATEUR');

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

    if (!$participant || !$participant->peutModerer()) {
        return response("Action non autorisée.", 403);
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

    if ($membre->banni) {
        return response('Participant déjà banni.', 409);
    }

    $sanction = new \App\Models\Sanction([
        'type' => 'BANNISSEMENT',
        'motif' => 'Non-respect des regles',
        'salon_id' => $salon->id,
        'utilisateur_id' => $membre->utilisateur_id,
        'auteur_id' => $utilisateur->id,
    ]);

    $sanction->appliquer();

    return 'Participant banni.';
});

Route::post('/salon/{code}/muet/{id}', function (Request $request, $code, $id) {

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

    if (!$participant || !$participant->peutModerer()) {
        return response("Action non autorisée.", 403);
    }

    $membre = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $id)
        ->firstOrFail();

    if ($membre->role === 'ADMIN') {
        return response('Action impossible.', 403);
    }

    if ($participant->role === 'MODERATEUR' && $membre->role !== 'MEMBRE') {
        return response('Action non autorisée.', 403);
    }

    if ($membre->muet) {
        return response('Participant déjà muet.', 409);
    }

    $sanction = new \App\Models\Sanction([
        'type' => 'MUTE',
        'motif' => 'Message inapproprie',
        'salon_id' => $salon->id,
        'utilisateur_id' => $membre->utilisateur_id,
        'auteur_id' => $utilisateur->id,
    ]);

    $sanction->appliquer();

    return 'Participant rendu muet.';
});

Route::post('/salon/{code}/sanction/{id}/lever', function (Request $request, $code, $id) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(403);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        abort(403);
    }

    // Recuperer la participation de l'utilisateur connecte
    $acteur = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->firstOrFail();

    if (!$acteur->peutModerer()) {
        abort(403);
    }

    // Recuperer la sanction dans le salon
    $sanction = \App\Models\Sanction::where('salon_id', $salon->id)
        ->where('id', $id)
        ->firstOrFail();

    // Recuperer le participant sanctionne
    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $sanction->utilisateur_id)
        ->firstOrFail();

    if ($participant->role === 'ADMIN') {
        abort(403);
    }

    if ($acteur->role === 'MODERATEUR' && $participant->role !== 'MEMBRE') {
        abort(403);
    }

    // Verifier que la sanction est encore active
    if ($sanction->date_fin !== null) {
        abort(409);
    }

    // Lever la sanction
    $sanction->lever();

    return 'Sanction levee.';
});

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


Route::post('/salon/{code}/exclure/{id}', function (Request $request, $code, $id) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(403);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        abort(403);
    }

    $acteur = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->firstOrFail();

    if (!$acteur->peutModerer()) {
        abort(403);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $id)
        ->firstOrFail();

    if ($participant->role === 'ADMIN') {
        abort(403);
    }

    if ($acteur->role === 'MODERATEUR' && $participant->role !== 'MEMBRE') {
        abort(403);
    }

    if ($participant->exclu || $participant->banni) {
        abort(409);
    }

    $sanction = new \App\Models\Sanction([
        'type' => 'EXCLUSION',
        'motif' => 'Non-respect des regles',
        'salon_id' => $salon->id,
        'utilisateur_id' => $id,
        'auteur_id' => $utilisateur->id,
    ]);

    $sanction->appliquer();

    return 'Participant exclu.';
});

Route::post('/salon/{code}/invitation', function (Request $request, $code) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(403);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        abort(403);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->firstOrFail();

    if (!$participant->peutModerer()) {
        abort(403);
    }

    $invitation = $salon->genererInvitation();

    return response()->json([
        'lien' => url('/invitation/' . $invitation->token),
        'date_expiration' => $invitation->date_expiration,
    ]);
});

Route::get('/invitation/{token}', function (Request $request, $token) {

    if (!$request->user()) {
        abort(401);
    }

    $invitation = Invitation::where('token', $token)->firstOrFail();

    if (!$invitation->estValide()) {
        abort(403);
    }

    $salon = $invitation->salon;
    if ($request->user()->est_invite && $salon->visibilite === "PRIVE") {
        abort(403);
    }

    if (!$salon->actif) {
        abort(403);
    }

    return view('invitation-test', [
        'invitation' => $invitation,
        'salon' => $salon,
    ]);
});

Route::post('/invitation/{token}', function (Request $request, $token) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(401);
    }

    return DB::transaction(function () use ($request, $token, $utilisateur) {

        $invitation = Invitation::where('token', $token)
            ->lockForUpdate()
            ->firstOrFail();

        if (!$invitation->estValide()) {
            abort(403);
        }

        $salon = $invitation->salon;
        if ($utilisateur->est_invite && $salon->visibilite === "PRIVE") {
            abort(403);
        }

        if (!$salon->actif) {
            abort(403);
        }

        $participant = Participation::where('salon_id', $salon->id)
            ->where('utilisateur_id', $utilisateur->id)
            ->lockForUpdate()
            ->first();

        if ($participant && $participant->banni) {
            abort(403);
        }

        // Verifier le mot de passe du salon prive
        if ($salon->visibilite === 'PRIVE') {

            $request->validate([
                'mot_de_passe' => ['required', 'string'],
            ]);

            if (!Hash::check($request->mot_de_passe, $salon->mot_de_passe)) {
                abort(403);
            }
        }

        // Lever une eventuelle exclusion
        if ($participant && $participant->exclu) {

            $sanction = Sanction::where('salon_id', $salon->id)
                ->where('utilisateur_id', $utilisateur->id)
                ->where('type', 'EXCLUSION')
                ->whereNull('date_fin')
                ->firstOrFail();

            $sanction->lever();
        }

        // Ajouter le participant
        $salon->ajouterParticipant($utilisateur->id);

        // Marquer l'invitation comme utilisee
        $invitation->utilisee = true;
        $invitation->save();

        if ($salon->visibilite === 'PRIVE') {
            $request->session()->put('salon_' . $salon->id, $utilisateur->id);
        }

        return redirect('/salon/' . $salon->code);
    });
});

Route::post('/invite', [\App\Http\Controllers\AuthController::class, 'connexionInvite'])
    ->middleware('throttle:5,1')
    ->name('invite.submit');

Route::view('/invite-test', 'auth.invite-test');


Route::post('/salon/{code}/quitter', function (Request $request, $code) {

    // Recuperer l'utilisateur connecte
    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(401);
    }

    // Recuperer le salon
    $salon = Salon::where('code', $code)->firstOrFail();

    // Recuperer le participant
    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->firstOrFail();

    // L'administrateur doit fermer son salon
    if ($participant->role === 'ADMIN') {
        return response('Vous devez fermer votre salon.', 403);
    }

    // Retirer le participant
    $salon->retirerParticipant($utilisateur->id);

    // Supprimer l'autorisation du salon prive
    $request->session()->forget('salon_' . $salon->id);

    // Retourner a la page d'accueil
    return redirect()->route('home');
});

Route::post('/salon/{code}/fermer', function (Request $request, $code) {

    // Recuperer l'utilisateur connecte
    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(401);
    }

    // Recuperer le salon
    $salon = Salon::where('code', $code)->firstOrFail();

    // Verifier si le salon est deja ferme
    if (!$salon->actif) {
        return response('Ce salon est deja ferme.', 403);
    }

    // Recuperer le participant
    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$participant) {
        abort(403);
    }

    // Verifier le role
    if ($participant->role !== 'ADMIN') {
        return response('Seul le createur peut fermer le salon.', 403);
    }

    // Verifier les droits
    if (!$participant->peutModerer()) {
        abort(403);
    }

    // Fermer le salon
    $salon->fermer();

    // Supprimer l'autorisation du salon prive
    $request->session()->forget('salon_' . $salon->id);

    // Retourner a la page d'accueil
    return redirect()->route('home');
});

Route::get('/salon/{code}/participants', function (Request $request, $code) {

    // Recuperer l'utilisateur connecte
    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(401);
    }

    // Recuperer le salon
    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        abort(403);
    }

    // Verifier la participation de l'utilisateur
    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$participant) {
        abort(403);
    }

    if (!$participant->present || $participant->banni || $participant->exclu) {
        abort(403);
    }

    // Refuser les invites dans les salons prives
    if ($utilisateur->est_invite && $salon->visibilite === 'PRIVE') {
        abort(403);
    }

    // Verifier l'autorisation du salon prive
    if ($salon->visibilite === 'PRIVE' && $participant->role !== 'ADMIN') {
        if ($request->session()->get('salon_' . $salon->id) !== $utilisateur->id) {
            abort(403);
        }
    }

    // Recuperer les participants presents
    $participants = Participation::where('salon_id', $salon->id)
        ->where('present', true)
        ->where('banni', false)
        ->where('exclu', false)
        ->get();

    // Preparer la liste
    $liste = [];

    foreach ($participants as $personne) {

        $liste[] = [
            'id' => $personne->utilisateur_id,
            'pseudo' => $personne->utilisateur->name,
            'role' => $personne->role,
            'muet' => $personne->muet,
            'est_invite' => $personne->utilisateur->est_invite
        ];
    }

    return response()->json($liste);
});

Route::get('/salon/{code}/sanctions', function (Request $request, $code) {

    // Recuperer l'utilisateur connecte
    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(401);
    }

    // Recuperer le salon
    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        abort(403);
    }

    // Recuperer la participation
    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    // Verifier les droits
    if (!$participant || !$participant->peutModerer()) {
        abort(403);
    }

    if ($utilisateur->est_invite) {
        abort(403);
    }

    // Verifier l'acces au salon prive
    if ($salon->visibilite === 'PRIVE' && $participant->role !== 'ADMIN') {
        if ($request->session()->get('salon_' . $salon->id) !== $utilisateur->id) {
            abort(403);
        }
    }

    // Recuperer les sanctions actives
    $sanctions = Sanction::where('salon_id', $salon->id)
        ->whereNull('date_fin')
        ->get();

    // Preparer la liste
    $liste = [];

    foreach ($sanctions as $sanction) {

        $membre = Participation::where('salon_id', $salon->id)
            ->where('utilisateur_id', $sanction->utilisateur_id)
            ->firstOrFail();

        // Un moderateur gere uniquement les membres
        if ($participant->role === 'MODERATEUR' && $membre->role !== 'MEMBRE') {
            continue;
        }

        $liste[] = [
            'id' => $sanction->id,
            'utilisateur_id' => $sanction->utilisateur_id,
            'pseudo' => $sanction->utilisateur->name,
            'type' => $sanction->type,
            'motif' => $sanction->motif,
            'date' => $sanction->date
        ];
    }

    return response()->json($liste);
});

Route::post('/salon/{code}/sauvegarder', function (Request $request, $code) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(401);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        abort(403);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$participant) {
        abort(403);
    }

    if ($participant->role !== 'ADMIN') {
        abort(403);
    }

    if (!$participant->peutModerer()) {
        abort(403);
    }

    // Sauvegarder le salon
    $salon->sauvegarder();

    // Supprimer l'acces prive de la session
    $request->session()->forget('salon_' . $salon->id);

    return redirect()->route('home');
});

Route::post('/salon/{code}/reprendre', function (Request $request, $code) {

    $utilisateur = $request->user();

    if (!$utilisateur) {
        abort(401);
    }

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->sauvegarde) {
        abort(403);
    }

    $participant = Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $utilisateur->id)
        ->first();

    if (!$participant) {
        abort(403);
    }

    if ($participant->role !== 'ADMIN') {
        abort(403);
    }

    if ($participant->banni || $participant->exclu) {
        abort(403);
    }

    // Reprendre le salon
    if (!$salon->reprendre()) {
        abort(403);
    }

    // Restaurer l'acces au salon prive
    if ($salon->visibilite === 'PRIVE') {
        $request->session()->put('salon_' . $salon->id, $utilisateur->id);
    }

    return redirect('/salon/' . $salon->code);
});
