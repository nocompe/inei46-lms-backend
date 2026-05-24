<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Observacion extends Model
{
    protected $table = 'observaciones';
    protected $primaryKey = 'id_observacion';
    protected $fillable = ['id_estudiante', 'id_docente', 'descripcion', 'fecha', 'tipo', 'prioridad'];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_estudiante');
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_docente');
    }
}
