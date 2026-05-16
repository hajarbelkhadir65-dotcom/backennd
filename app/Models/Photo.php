<?php
namespace App\Models;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Model;

class Photo extends Model
{
    protected $fillable = ['sinistre_id', 'path'];

    protected $appends = ['url'];

    public function sinistre() {
        return $this->belongsTo(Sinistre::class);
    }

    public function getUrlAttribute(): string
{
    // asset() génère l'URL complète avec http://votre-domaine.com/
    return asset('storage/' . $this->path);
}
}
