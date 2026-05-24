<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Calificacion extends Model
{
    protected $table = 'calificaciones';

    protected $fillable = [
        'entrega_id',
        'puntaje',
        'observacion',
        'docente_id',
        'fecha_registro',
    ];

    protected function casts(): array
    {
        return [
            'puntaje' => 'decimal:2',
            'fecha_registro' => 'datetime',
        ];
    }

    public function entrega(): BelongsTo
    {
        return $this->belongsTo(EntregaTarea::class, 'entrega_id');
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'docente_id');
    }
}
