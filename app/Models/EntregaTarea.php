<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EntregaTarea extends Model
{
    protected $table = 'entregas_tarea';

    protected $fillable = [
        'tarea_id',
        'estudiante_id',
        'contenido',
        'archivo_url',
        'fecha_entrega',
        'estado',
    ];

    protected function casts(): array
    {
        return ['fecha_entrega' => 'datetime'];
    }

    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class);
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'estudiante_id');
    }

    public function calificacion(): HasOne
    {
        return $this->hasOne(Calificacion::class, 'entrega_id');
    }
}
