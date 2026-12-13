<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Sanction extends Model
{
    protected $table = 'sanctions';

    public $timestamps = false;

    protected $fillable = [
        'type',
        'motif',
        'date',
        'date_fin',
        'date_expiration',
        'salon_id',
        'utilisateur_id',
        'auteur_id',
    ];

    protected $casts = [
        'date' => 'datetime',
        'date_fin' => 'datetime',
        'date_expiration' => 'datetime',
    ];

    public function salon()
    {
        return $this->belongsTo(Salon::class, 'salon_id');
    }

    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function appliquer()
    {
        DB::transaction(function () {

            if ($this->exists || $this->date_fin !== null) {
                throw new \Exception('Sanction invalide.');
            }

            $participant = Participation::where('salon_id', $this->salon_id)
                ->where('utilisateur_id', $this->utilisateur_id)
                ->lockForUpdate()
                ->firstOrFail();

            $sanction = Sanction::where('salon_id', $this->salon_id)
                ->where('utilisateur_id', $this->utilisateur_id)
                ->where('type', $this->type)
                ->whereNull('date_fin')
                ->first();

            if ($sanction) {
                throw new \Exception('Sanction deja active.');
            }

            if ($this->type === 'MUTE') {
                $participant->muet = true;
            } elseif ($this->type === 'BANNISSEMENT') {
                $participant->banni = true;
            } elseif ($this->type === 'EXCLUSION') {
                $participant->exclu = true;
            } else {
                throw new \Exception('Type non pris en charge.');
            }

            $participant->save();

            $this->date = now();
            $this->save();
        });
    }

    public function lever()
    {
        if (!$this->exists) {
            return;
        }

        DB::transaction(function () {

            $participant = Participation::where('salon_id', $this->salon_id)
                ->where('utilisateur_id', $this->utilisateur_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->refresh();

            if ($this->date_fin !== null) {
                return;
            }

            if ($this->type === 'MUTE') {
                $participant->muet = false;
            } elseif ($this->type === 'BANNISSEMENT') {
                $participant->banni = false;
            } elseif ($this->type === 'EXCLUSION') {
                $participant->exclu = false;
            } else {
                throw new \Exception('Type non pris en charge.');
            }

            $participant->save();

            $this->date_fin = now();
            $this->save();
        });
    }

    public static function levererExclusionsExpirees($salonId = null)
    {
        $query = self::where('type', 'EXCLUSION')
            ->whereNull('date_fin')
            ->whereNotNull('date_expiration')
            ->where('date_expiration', '<=', now());

        if ($salonId !== null) {
            $query->where('salon_id', $salonId);
        }

        $sanctions = $query->get();

        foreach ($sanctions as $sanction) {
            $sanction->lever();
        }
    }
}
