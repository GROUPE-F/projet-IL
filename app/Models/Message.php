<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $table = 'messages';

    public $timestamps = false;

    protected $fillable = [
       'salon_id',
       'utilisateur_id',
       'contenu',
       'date_envoi',
       'supprime',
    ];

    protected $casts = [
        'supprime' => 'boolean',
        'date_envoi' => 'datetime',
    ];

    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }
}