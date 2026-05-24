<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mensaje extends Model
{
    protected $table = 'mensajes';
    protected $primaryKey = 'id_mensaje';
    protected $fillable = ['id_usuario_emisor', 'asunto', 'contenido', 'fecha_envio', 'estado'];

    protected function casts(): array
    {
        return ['fecha_envio' => 'datetime'];
    }

    public function emisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_emisor');
    }

    public function destinatarios(): HasMany
    {
        return $this->hasMany(MensajeDestinatario::class, 'id_mensaje');
    }
}
