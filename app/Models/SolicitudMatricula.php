<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SolicitudMatricula extends Model
{
    protected $table = 'solicitudes_matricula';

    protected $fillable = [
        'padre_id', 'estudiante_id',
        'estudiante_dni', 'estudiante_nombres', 'estudiante_apellidos',
        'estudiante_fecha_nacimiento', 'estudiante_genero',
        'direccion_estudiante', 'nivel_educativo', 'telefono_contacto',
        'condicion', 'observaciones_padre', 'codigo_matricula',
        'grado_solicitado', 'seccion_solicitada', 'parentesco',
        'anio_lectivo', 'estado', 'motivo_rechazo', 'observaciones_admin',
        'fecha_solicitud', 'fecha_revision', 'revisado_por',
    ];

    protected function casts(): array
    {
        return [
            'estudiante_fecha_nacimiento' => 'date',
            'fecha_solicitud' => 'datetime',
            'fecha_revision' => 'datetime',
        ];
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(User::class, 'padre_id');
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'estudiante_id');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoMatricula::class, 'solicitud_id');
    }
}
