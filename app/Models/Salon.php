<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Salon extends Model
{
    protected $table = 'salons';

    public $timestamps = false;

    protected $fillable = [
        'nom',
        'visibilite',
        'mot_de_passe',
        'actif',
        'date_creation',
    ];

    protected $hidden = [
        'mot_de_passe',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'date_creation' => 'datetime',
    ];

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

    public function participations()
    {
        return $this->hasMany(Participation::class, 'salon_id');
    }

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
}
