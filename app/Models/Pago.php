<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $table = 'pagos';
    protected $primaryKey = 'id_pago';
    protected $fillable = [
        'id_matricula', 'id_estudiante', 'concepto', 'monto',
        'fecha_pago', 'fecha_vencimiento', 'metodo_pago', 'estado',
        'referencia', 'gateway', 'transaction_id', 'moneda', 'gateway_response',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'fecha_pago' => 'date',
            'fecha_vencimiento' => 'date',
            'gateway_response' => 'array',
        ];
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_estudiante');
    }

    public function matricula(): BelongsTo
    {
        return $this->belongsTo(Matricula::class, 'id_matricula');
    }
}
