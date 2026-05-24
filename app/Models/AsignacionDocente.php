<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsignacionDocente extends Model
{
    protected $table = 'asignaciones_docente';
    protected $primaryKey = 'id_asignacion';

    protected $fillable = [
        'id_docente', 'id_curso', 'aula', 'periodo', 'fecha_asignacion', 'estado',
    ];

    protected function casts(): array
    {
        return ['fecha_asignacion' => 'date'];
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_docente');
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'id_curso');
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class, 'id_asignacion');
    }
}
