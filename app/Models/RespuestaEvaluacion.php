<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RespuestaEvaluacion extends Model
{
    protected $table = 'respuestas_evaluacion';

    protected $fillable = [
        'tarea_id', 'pregunta_id', 'estudiante_id',
        'respuesta', 'correcta', 'puntaje_obtenido',
    ];

    protected function casts(): array
    {
        return [
            'correcta' => 'boolean',
            'puntaje_obtenido' => 'decimal:2',
        ];
    }

    public function pregunta(): BelongsTo
    {
        return $this->belongsTo(Pregunta::class);
    }

    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class);
    }
}
