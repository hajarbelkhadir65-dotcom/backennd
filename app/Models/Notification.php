<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Models\Sinistre;


class Notification extends Model
{
    protected $fillable = [
        'sinistre_id',
        'statut_annonce',
        'is_sent',
        'scheduled_at',
        'cancelled_at',
    ];

    protected $casts = [
        'is_sent' => 'boolean',
        'scheduled_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function sinistre()
    {
        return $this->belongsTo(Sinistre::class, 'sinistre_id');
    }
}


