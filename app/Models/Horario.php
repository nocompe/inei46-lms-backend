<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Horario extends Model
{
    protected $table = 'horarios';
    protected $primaryKey = 'id_horario';
    protected $fillable = ['id_asignacion', 'dia_semana', 'hora_inicio', 'hora_fin', 'aula'];

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(AsignacionDocente::class, 'id_asignacion');
    }
}
