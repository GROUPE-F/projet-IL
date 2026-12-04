<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use App\Models\Participation;
use App\Models\Invitation;
use App\Models\Sanction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class InvitationController extends Controller
{
    // Generer une invitation
    public function generer(Request $request, $code)
    {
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

        if ($utilisateur->est_invite) {
            abort(403);
        }

        // Verifier l'acces au salon prive
        if ($salon->visibilite === 'PRIVE') {
            if ($participant->role !== 'ADMIN') {
                if ($request->session()->get('salon_' . $salon->id) !== $utilisateur->id) {
                    abort(403);
                }
            }
        }

        $invitation = $salon->genererInvitation();

        return response()->json([
            'lien' => url('/invitation/' . $invitation->token),
            'date_expiration' => $invitation->date_expiration,
        ]);
    }

    // Afficher une invitation
    public function afficher(Request $request, $token)
    {
        $utilisateur = $request->user();

        if (!$utilisateur) {
            abort(401);
        }

        $invitation = Invitation::where('token', $token)
            ->firstOrFail();

        if (!$invitation->estValide()) {
            abort(403);
        }

        $salon = $invitation->salon;

        if ($utilisateur->est_invite && $salon->visibilite === 'PRIVE') {
            abort(403);
        }

        if (!$salon->actif) {
            abort(403);
        }

        // Rechercher la participation de l'utilisateur
        $participant = Participation::where('salon_id', $salon->id)
            ->where('utilisateur_id', $utilisateur->id)
            ->first();

        // Refuser l'affichage si l'utilisateur est banni
        if ($participant && $participant->banni) {
            abort(403);
        }

        return view('invitation-test', [
            'invitation' => $invitation,
            'salon' => $salon,
        ]);
    }

    // Utiliser une invitation
    public function utiliser(Request $request, $token)
    {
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

            if ($utilisateur->est_invite && $salon->visibilite === 'PRIVE') {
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
                    'mot_de_passe' => 'required|string',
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
    }
}
