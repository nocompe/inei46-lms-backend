<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacionUsuario extends Model
{
    protected $table = 'notificacion_usuario';
    protected $primaryKey = 'id_notificacion_usuario';
    protected $fillable = ['id_notificacion', 'id_usuario', 'leido', 'fecha_lectura'];

    protected function casts(): array
    {
        return ['leido' => 'boolean', 'fecha_lectura' => 'datetime'];
    }

    public function notificacion(): BelongsTo
    {
        return $this->belongsTo(Notificacion::class, 'id_notificacion');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario');
    }
}
