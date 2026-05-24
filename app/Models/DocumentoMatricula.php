<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentoMatricula extends Model
{
    protected $table = 'documentos_matricula';

    protected $fillable = [
        'solicitud_id', 'tipo', 'nombre_original',
        'archivo_url', 'tamano_kb', 'fecha_subida',
    ];

    protected function casts(): array
    {
        return ['fecha_subida' => 'datetime'];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(SolicitudMatricula::class, 'solicitud_id');
    }
}
