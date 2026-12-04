<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Participation extends Model
{
    protected $table = 'participations';

    public $timestamps = false;

    protected $fillable = [
        'utilisateur_id',
        'salon_id',
        'role',
        'muet',
        'banni',
        'exclu',
        'present',
        'date_arrivee',
    ];

    protected $casts = [
        'muet' => 'boolean',
        'banni' => 'boolean',
        'exclu' => 'boolean',
        'present' => 'boolean',
        'date_arrivee' => 'datetime',
    ];

    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }

    public function salon()
    {
        return $this->belongsTo(Salon::class, 'salon_id');
    }

    // Ajouter le createur du salon
    public static function ajouterCreateur($idUtilisateur, $idSalon)
    {
        return self::firstOrCreate([
            'utilisateur_id' => $idUtilisateur,
            'salon_id' => $idSalon,
        ], [
            'role' => 'ADMIN',
            'present' => true,
        ]);
    }

    // Ajouter un membre au salon
    public static function ajouterMembre($idUtilisateur, $idSalon)
    {
        $participant = self::firstOrCreate([
            'utilisateur_id' => $idUtilisateur,
            'salon_id' => $idSalon,
        ], [
            'role' => 'MEMBRE',
            'present' => true,
        ]);

        // Verifier si le participant est banni
        if ($participant->banni) {
            return $participant;
        }

        // Verifier si le participant est exclu
        if ($participant->exclu) {
            return $participant;
        }

        // Le participant est de nouveau present
        $participant->present = true;
        $participant->save();

        return $participant;
    }

    // Verifier les droits du participant
    public function peutModerer()
    {
        if ($this->banni) {
            return false;
        }

        if ($this->exclu) {
            return false;
        }

        if (!$this->present) {
            return false;
        }

        if ($this->role === 'ADMIN') {
            return true;
        }

        if ($this->role === 'MODERATEUR') {
            return true;
        }

        return false;
    }

    // Modifier le role du participant
    public function changerRole($role)
    {
        if ($role !== 'MEMBRE' && $role !== 'MODERATEUR') {
            throw new \Exception('Role invalide.');
        }

        $this->role = $role;
        $this->save();
    }
}
