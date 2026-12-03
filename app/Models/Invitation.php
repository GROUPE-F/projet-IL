<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    protected $table = 'invitations';

    public $timestamps = false;

    protected $fillable = [
        'token',
        'date_expiration',
        'utilisee',
        'salon_id',
    ];

    protected $casts = [
        'date_expiration' => 'datetime',
        'utilisee' => 'boolean',
    ];

    public function salon()
    {
        return $this->belongsTo(Salon::class, 'salon_id');
    }

    public function estValide()
    {
        if ($this->utilisee) {
            return false;
        }

        if ($this->date_expiration <= now()) {
            return false;
        }

        return true;
    }
}
