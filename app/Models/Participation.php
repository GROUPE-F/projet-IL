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
        'date_arrivee',
    ];

    protected $casts = [
        'muet' => 'boolean',
        'banni' => 'boolean',
        'exclu' => 'boolean',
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

    public static function ajouterCreateur($utilisateurId, $salonId)
    {
        return self::firstOrCreate([
            'utilisateur_id' => $utilisateurId,
            'salon_id' => $salonId,
        ], [
            'role' => 'ADMIN',
        ]);
    }

    public static function ajouterMembre($utilisateurId, $salonId)
    {
        return self::firstOrCreate([
            'utilisateur_id' => $utilisateurId,
            'salon_id' => $salonId,
        ], [
            'role' => 'MEMBRE',
        ]);
    }

    public function peutModerer()
    {
        if ($this->banni || $this->exclu) {
            return false;
        }

        if ($this->role === 'ADMIN' || $this->role === 'MODERATEUR') {
            return true;
        }

        return false;
    }

    public function changerRole($role)
    {
        if ($role !== 'MEMBRE' && $role !== 'MODERATEUR') {
            throw new \Exception('Role invalide.');
        }

        $this->role = $role;
        $this->save();
    }
}
