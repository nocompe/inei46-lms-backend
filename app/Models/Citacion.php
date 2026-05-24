<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Citacion extends Model
{
    protected $table = 'citaciones';
    protected $primaryKey = 'id_citacion';
    protected $fillable = ['id_padre', 'id_docente', 'id_estudiante', 'motivo', 'fecha', 'hora', 'estado'];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_padre');
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_docente');
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_estudiante');
    }
}
