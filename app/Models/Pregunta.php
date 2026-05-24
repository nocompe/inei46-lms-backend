<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pregunta extends Model
{
    protected $table = 'preguntas';
    protected $fillable = ['tarea_id', 'numero', 'enunciado', 'tipo', 'opciones', 'respuesta_correcta', 'puntaje'];

    protected function casts(): array
    {
        return [
            'opciones' => 'array',
            'puntaje' => 'decimal:2',
        ];
    }

    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class);
    }
}
