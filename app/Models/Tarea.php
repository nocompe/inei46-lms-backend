<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tarea extends Model
{
    protected $table = 'tareas';

    protected $fillable = [
        'curso_id',
        'tipo',
        'titulo',
        'descripcion',
        'fecha_limite',
        'puntaje_maximo',
        'publicada',
    ];

    protected function casts(): array
    {
        return [
            'fecha_limite' => 'datetime',
            'puntaje_maximo' => 'decimal:2',
            'publicada' => 'boolean',
        ];
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(EntregaTarea::class, 'tarea_id');
    }

    public function preguntas(): HasMany
    {
        return $this->hasMany(Pregunta::class)->orderBy('numero');
    }
}
