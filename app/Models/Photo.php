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
        return Storage::disk('public')->url($this->path);
    }
}
