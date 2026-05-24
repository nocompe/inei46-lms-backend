<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MensajeDestinatario extends Model
{
    protected $table = 'mensaje_destinatario';
    protected $primaryKey = 'id_mensaje_destinatario';
    protected $fillable = ['id_mensaje', 'id_usuario_destinatario', 'leido', 'fecha_lectura'];

    protected function casts(): array
    {
        return ['leido' => 'boolean', 'fecha_lectura' => 'datetime'];
    }

    public function mensaje(): BelongsTo
    {
        return $this->belongsTo(Mensaje::class, 'id_mensaje');
    }

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_destinatario');
    }
}
