<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use App\Models\Participation;
use App\Models\Sanction;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    // Verifier l'acces au salon prive
    private function verifierAccesPrive($request, $salon, $participant)
    {
        if ($salon->visibilite === 'PRIVE') {

            if ($request->user()->est_invite) {
                abort(403);
            }

            if ($participant->role !== 'ADMIN') {

                if ($request->session()->get('salon_' . $salon->id) !== $request->user()->id) {
                    abort(403);
                }
            }
        }
    }

    // Nommer un moderateur
    public function nommerModerateur(Request $request, $code, $id)
    {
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

        if (!$admin || $admin->role !== 'ADMIN' || !$admin->peutModerer()) {
            return response('Action non autorisée.', 403);
        }

        $this->verifierAccesPrive($request, $salon, $admin);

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

        // Ne pas exposer les informations personnelles
        return $membre->unsetRelation('utilisateur');
    }

    // Rétrograder un modérateur en membre
    public function retrograderMembre(Request $request, $code, $id)
    {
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

        if (!$admin || $admin->role !== 'ADMIN' || !$admin->peutModerer()) {
            return response('Action non autorisée.', 403);
        }

        $this->verifierAccesPrive($request, $salon, $admin);

        $moderateur = Participation::where('salon_id', $salon->id)
            ->where('utilisateur_id', $id)
            ->firstOrFail();

        if ($moderateur->role !== 'MODERATEUR') {
            return response('Action impossible.', 403);
        }

        $moderateur->changerRole('MEMBRE');

        return $moderateur->unsetRelation('utilisateur');
    }

    // Bannir un participant
    public function bannir(Request $request, $code, $id)
    {
        $request->validate([
            'motif' => 'nullable|string|max:255',
        ]);

        $motif = trim($request->input('motif', '')) ?: 'Aucun motif';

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
            return response('Action non autorisée.', 403);
        }

        $this->verifierAccesPrive($request, $salon, $participant);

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

        $sanction = new Sanction([
            'type' => 'BANNISSEMENT',
            'motif' => $motif,
            'salon_id' => $salon->id,
            'utilisateur_id' => $membre->utilisateur_id,
            'auteur_id' => $utilisateur->id,
        ]);

        $sanction->appliquer();

        return 'Participant banni.';
    }

    // Rendre un participant muet
    public function rendreMuet(Request $request, $code, $id)
    {
        $request->validate([
            'motif' => 'nullable|string|max:255',
        ]);

        $motif = trim($request->input('motif', '')) ?: 'Aucun motif';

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
            return response('Action non autorisée.', 403);
        }

        $this->verifierAccesPrive($request, $salon, $participant);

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

        $sanction = new Sanction([
            'type' => 'MUTE',
            'motif' => $motif,
            'salon_id' => $salon->id,
            'utilisateur_id' => $membre->utilisateur_id,
            'auteur_id' => $utilisateur->id,
        ]);

        $sanction->appliquer();

        return 'Participant rendu muet.';
    }

    // Exclure un participant
    public function exclure(Request $request, $code, $id)
    {
        $request->validate([
            'motif' => 'nullable|string|max:255',
            'duree_minutes' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    $duree = (int) $value;

                    $choixRapides = [5, 15, 60, 1440, 4320, 7200, 10080];

                    if (
                        !in_array($duree, $choixRapides, true)
                        && ($duree < 30 || $duree > 10080 || $duree % 5 !== 0)
                    ) {
                        $fail('La durée choisie est invalide.');
                    }
                },
            ],
        ]);

        $motif = trim($request->input('motif', '')) ?: 'Aucun motif';

        $dateExpiration = now()->addMinutes(
            (int) $request->input('duree_minutes')
        );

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

        $this->verifierAccesPrive($request, $salon, $acteur);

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

        $sanction = new Sanction([
            'type' => 'EXCLUSION',
            'motif' => $motif,
            'date_expiration' => $dateExpiration,
            'salon_id' => $salon->id,
            'utilisateur_id' => $id,
            'auteur_id' => $utilisateur->id,
        ]);

        $sanction->appliquer();

        return 'Participant exclu.';
    }

    // Lever une sanction
    public function leverSanction(Request $request, $code, $id)
    {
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

        $this->verifierAccesPrive($request, $salon, $acteur);

        // Recuperer la sanction
        $sanction = Sanction::where('salon_id', $salon->id)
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

        if ($sanction->date_fin !== null) {
            abort(409);
        }

        $sanction->lever();

        return 'Sanction levee.';
    }

    // Recuperer la liste des sanctions
    public function sanctions(Request $request, $code)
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

        if (!$participant || !$participant->peutModerer()) {
            abort(403);
        }

        if ($utilisateur->est_invite) {
            abort(403);
        }

        $this->verifierAccesPrive($request, $salon, $participant);
        Sanction::levererExclusionsExpirees($salon->id);

        // Recuperer les sanctions actives
        $sanctions = Sanction::where('salon_id', $salon->id)
            ->whereNull('date_fin')
            ->get();

        $liste = [];

        foreach ($sanctions as $sanction) {

            $membre = Participation::where('salon_id', $salon->id)
                ->where('utilisateur_id', $sanction->utilisateur_id)
                ->firstOrFail();

            if ($participant->role === 'MODERATEUR' && $membre->role !== 'MEMBRE') {
                continue;
            }

            $liste[] = [
                'id' => $sanction->id,
                'utilisateur_id' => $sanction->utilisateur_id,
                'pseudo' => $sanction->utilisateur->name,
                'type' => $sanction->type,
                'motif' => $sanction->motif,
                'date' => $sanction->date,
                'date_expiration' => $sanction->date_expiration
            ];
        }

        return response()->json($liste);
    }
}
