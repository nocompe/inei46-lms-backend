<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'dni',
        'nombres',
        'apellidos',
        'email',
        'password',
        'telefono',
        'rol_id',
        'grado',
        'seccion',
        'estado',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'estado' => 'boolean',
        ];
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class);
    }

    public function cursosDictados(): HasMany
    {
        return $this->hasMany(Curso::class, 'docente_id');
    }

    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class, 'estudiante_id');
    }

    public function hijos(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'padre_estudiante', 'padre_id', 'estudiante_id')
            ->withPivot('parentesco')
            ->withTimestamps();
    }

    public function padres(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'padre_estudiante', 'estudiante_id', 'padre_id')
            ->withPivot('parentesco')
            ->withTimestamps();
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(EntregaTarea::class, 'estudiante_id');
    }

    public function estudiante(): HasOne
    {
        return $this->hasOne(Estudiante::class);
    }

    public function docente(): HasOne
    {
        return $this->hasOne(Docente::class);
    }

    public function padre(): HasOne
    {
        return $this->hasOne(Padre::class);
    }

    public function esEstudiante(): bool
    {
        return optional($this->rol)->nombre === 'estudiante';
    }

    public function esDocente(): bool
    {
        return optional($this->rol)->nombre === 'docente';
    }

    public function esPadre(): bool
    {
        return optional($this->rol)->nombre === 'padre';
    }

    public function esAdmin(): bool
    {
        return optional($this->rol)->nombre === 'admin';
    }
}
