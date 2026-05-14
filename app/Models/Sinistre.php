<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sinistre extends Model
{
    use HasFactory;

 protected $fillable = [
    'user_id',
    'date_accident',
    'heure_accident',
    'ville',
    'type_accident',
    'expert_id',
    'description',
    'lieu_precis', // Doit être ici
    'latitude',    // Doit être ici
    'longitude',   // Doit être ici
    'police',
    'statut',
];
    /**
     * Un sinistre appartient à un client (User)
     */
    public function client() {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Un sinistre est traité par un expert (Expert)
     */
    public function expert() {
        // expert_id référence directement une entrée dans la table users (role=expert)
        return $this->belongsTo(User::class, 'expert_id');
    }


    /**
     * Un sinistre peut avoir plusieurs photos
     */
   public function photos() {
    return $this->hasMany(Photo::class, 'sinistre_id');
}

    /**
     * Un sinistre a un seul rapport d'expertise
     */
    public function rapport() {
        return $this->hasOne(RapportExpertise::class);
    }
}