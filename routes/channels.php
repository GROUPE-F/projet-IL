<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('salon.{code}', function ($user, $code) {

    $salon = \App\Models\Salon::where('code', $code)->first();

    if (!$salon || !$salon->actif) {
        return false;
    }

    $participant = \App\Models\Participation::where('salon_id', $salon->id)
        ->where('utilisateur_id', $user->id)
        ->first();

    if (!$participant || !$participant->present || $participant->banni || $participant->exclu) {
        return false;
    }

    if ($salon->visibilite === 'PRIVE') {
        return !$user->est_invite
            && session('salon_' . $salon->id) === $user->id;
    }

    return ['id' => $user->id, 'name' => $user->name];
});
