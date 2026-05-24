<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Curso extends Model
{
    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'grado',
        'seccion',
        'docente_id',
        'periodo',
        'estado',
    ];

    protected function casts(): array
    {
        return ['estado' => 'boolean'];
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'docente_id');
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    public function unidades(): HasMany
    {
        return $this->hasMany(Unidad::class)->orderBy('numero');
    }

    public function tareas(): HasMany
    {
        return $this->hasMany(Tarea::class);
    }
}
