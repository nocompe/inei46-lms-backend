<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notificacion extends Model
{
    protected $table = 'notificaciones';
    protected $primaryKey = 'id_notificacion';
    protected $fillable = ['titulo', 'mensaje', 'tipo', 'fecha_envio'];

    protected function casts(): array
    {
        return ['fecha_envio' => 'datetime'];
    }

    public function destinatarios(): HasMany
    {
        return $this->hasMany(NotificacionUsuario::class, 'id_notificacion');
    }
}
