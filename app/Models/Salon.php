<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Salon extends Model
{
    protected $table = 'salons';

    // Desactiver les dates automatiques
    public $timestamps = false;

    // Champs autorises
    protected $fillable = [
        'nom',
        'visibilite',
        'mot_de_passe',
        'actif',
        'date_creation',
    ];

    // Champs caches
    protected $hidden = [
        'mot_de_passe',
    ];

    // Types des attributs
    protected $casts = [
        'actif' => 'boolean',
        'date_creation' => 'datetime',
    ];

    // Generer le code du salon
    protected static function booted()
    {
        static::creating(function ($salon) {
            $salon->code = Str::upper(Str::random(8));
        });
    }

    public function lienInvitation()
    {
        return url('/salon/' . $this->code);
    }

    // Recuperer les participations du salon
    public function participations()
    {
        return $this->hasMany(Participation::class, 'salon_id');
    }

    // Recuperer les invitations du salon
    public function invitations()
    {
        return $this->hasMany(Invitation::class, 'salon_id');
    }

    public function genererInvitation()
    {
        $invitation = Invitation::create([
            'token' => Str::random(32),
            'date_expiration' => now()->addHours(24),
            'utilisee' => false,
            'salon_id' => $this->id,
        ]);

        return $invitation;
    }

    // Retirer un participant du salon
    public function retirerParticipant($idUtilisateur)
    {
        $participant = Participation::where('salon_id', $this->id)
            ->where('utilisateur_id', $idUtilisateur)
            ->firstOrFail();

        $participant->present = false;
        $participant->save();
    }
}
