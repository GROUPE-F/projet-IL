<?php

use App\Models\Salon;
use App\Models\Participation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/salon/{code}', function (Request $request, $code) {

    $salon = Salon::where('code', $code)->firstOrFail();

    if (!$salon->actif) {
        return response('Ce salon est fermé.', 403);
    }

    if ($salon->visibilite === 'PRIVE') {
        if (!$request->session()->has('salon_' . $salon->id)) {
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
        $request->session()->put('salon_' . $salon->id, true);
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
