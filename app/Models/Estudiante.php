<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estudiante extends Model
{
    use HasFactory;

    protected $table = 'estudiantes';

    protected $fillable = [
        'user_id',
        'codigo_estudiante',
        'fecha_nacimiento',
        'genero',
        'direccion',
        'grado',
        'seccion',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'estado' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function padres(): BelongsToMany
    {
        return $this->belongsToMany(
            Padre::class,
            'padre_estudiante',
            'estudiante_id',
            'padre_id',
            'user_id',
            'user_id'
        )->withPivot('parentesco')->withTimestamps();
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class, 'estudiante_id', 'user_id');
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(EntregaTarea::class, 'estudiante_id', 'user_id');
    }
}
