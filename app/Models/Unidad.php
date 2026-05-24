<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unidad extends Model
{
    protected $table = 'unidades';
    protected $fillable = ['curso_id', 'numero', 'titulo', 'descripcion'];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function contenidos(): HasMany
    {
        return $this->hasMany(Contenido::class)->orderBy('id');
    }
}
