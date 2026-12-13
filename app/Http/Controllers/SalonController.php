<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use App\Models\Participation;
use App\Models\Sanction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class SalonController extends Controller
{
    // Afficher un salon
    public function afficher(Request $request, $code)
    {
        $utilisateur = $request->user();

        if (!$utilisateur) {
            return response('Vous devez vous connecter.', 401);
        }

        $salon = Salon::where('code', $code)->firstOrFail();

        Sanction::levererExclusionsExpirees($salon->id);

        if ($utilisateur->est_invite && $salon->visibilite === 'PRIVE') {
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

        if ($participant && !$participant->present) {
            return response("Vous devez rejoindre le salon.", 403);
        }

        if ($salon->visibilite === 'PRIVE') {
            if ($request->session()->get('salon_' . $salon->id) !== $utilisateur->id) {
                return response('Mot de passe nécessaire.', 403);
            }
        }

        if ($request->prefers(['application/json', 'text/html']) === 'text/html') {

            if (!$participant) {
                return response('Vous devez rejoindre le salon.', 403);
            }

            return view('pages.salon', compact('salon', 'participant'));
        }

        return $salon;
    }

    // Rejoindre un salon
    public function rejoindre(Request $request, $code)
    {
        $utilisateur = $request->user();

        if (!$utilisateur) {
            return response('Vous devez vous connecter.', 401);
        }

        $salon = Salon::where('code', $code)->firstOrFail();

        Sanction::levererExclusionsExpirees($salon->id);

        if ($utilisateur->est_invite && $salon->visibilite === 'PRIVE') {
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

        if ($salon->visibilite === 'PRIVE') {

            $motDePasse = $request->post('mot_de_passe');

            if (!is_string($motDePasse) || $motDePasse === '') {
                return response('Mot de passe manquant.', 422);
            }

            if (!Hash::check($motDePasse, $salon->mot_de_passe)) {
                return response('Mot de passe incorrect.', 403);
            }
        }

        $salon->ajouterParticipant($utilisateur->id);

        if ($salon->visibilite === 'PRIVE') {
            $request->session()->put('salon_' . $salon->id, $utilisateur->id);
        }

        return redirect('/salon/' . $salon->code);
    }

    // Creer un salon
    public function creer(Request $request)
    {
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

        if ($salon->visibilite === 'PRIVE') {
            $request->session()->put('salon_' . $salon->id, $utilisateur->id);
        }

        // Rediriger si la creation vient du formulaire
        if ($request->routeIs('salons.create.submit')) {
            return redirect('/salon/' . $salon->code);
        }
        return $salon;
    }

    // Quitter un salon
    public function quitter(Request $request, $code)
    {
        $utilisateur = $request->user();

        if (!$utilisateur) {
            abort(401);
        }

        $salon = Salon::where('code', $code)->firstOrFail();

        $participant = Participation::where('salon_id', $salon->id)
            ->where('utilisateur_id', $utilisateur->id)
            ->firstOrFail();

        if ($participant->role === 'ADMIN') {
            return response('Vous devez fermer votre salon.', 403);
        }

        $salon->retirerParticipant($utilisateur->id);

        $request->session()->forget('salon_' . $salon->id);

        return redirect()->route('home');
    }

    // Fermer un salon
    public function fermer(Request $request, $code)
    {
        $utilisateur = $request->user();

        if (!$utilisateur) {
            abort(401);
        }

        $salon = Salon::where('code', $code)->firstOrFail();

        if (!$salon->actif) {
            return response('Ce salon est deja ferme.', 403);
        }

        $participant = Participation::where('salon_id', $salon->id)
            ->where('utilisateur_id', $utilisateur->id)
            ->first();

        if (!$participant) {
            abort(403);
        }

        if ($participant->role !== 'ADMIN') {
            return response('Seul le createur peut fermer le salon.', 403);
        }

        if (!$participant->peutModerer()) {
            abort(403);
        }

        $salon->fermer();

        $request->session()->forget('salon_' . $salon->id);

        return redirect()->route('home');
    }

    // Recuperer la liste des participants
    public function participants(Request $request, $code)
    {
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

        if (!$participant->present || $participant->banni || $participant->exclu) {
            abort(403);
        }

        if ($utilisateur->est_invite && $salon->visibilite === 'PRIVE') {
            abort(403);
        }

        if ($salon->visibilite === 'PRIVE' && $participant->role !== 'ADMIN') {
            if ($request->session()->get('salon_' . $salon->id) !== $utilisateur->id) {
                abort(403);
            }
        }

        $participants = Participation::where('salon_id', $salon->id)
            ->where(function ($query) {
                $query->where('present', true)
                    ->orWhere('banni', true)
                    ->orWhere('exclu', true);
            })
            ->get();

        $liste = [];

        foreach ($participants as $personne) {
            $liste[] = [
                'id' => $personne->utilisateur_id,
                'pseudo' => $personne->utilisateur->name,
                'role' => $personne->role,
                'muet' => $personne->muet,
                'banni' => $personne->banni,
                'exclu' => $personne->exclu,
                'present' => $personne->present,
                'est_invite' => $personne->utilisateur->est_invite
            ];
        }

        return response()->json($liste);
    }

    // Sauvegarder un salon
    public function sauvegarder(Request $request, $code)
    {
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

        $salon->sauvegarder();

        $request->session()->forget('salon_' . $salon->id);

        return redirect()->route('home');
    }

    // Reprendre un salon
    public function reprendre(Request $request, $code)
    {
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

        if (!$salon->reprendre()) {
            abort(403);
        }

        if ($salon->visibilite === 'PRIVE') {
            $request->session()->put('salon_' . $salon->id, $utilisateur->id);
        }

        return redirect('/salon/' . $salon->code);
    }
}
