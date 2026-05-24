<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $rolEstudiante = DB::table('roles')->where('nombre', 'estudiante')->value('id');
        $rolDocente    = DB::table('roles')->where('nombre', 'docente')->value('id');
        $rolPadre      = DB::table('roles')->where('nombre', 'padre')->value('id');

        if ($rolEstudiante) {
            $usuarios = DB::table('users')
                ->where('rol_id', $rolEstudiante)
                ->whereNotIn('id', DB::table('estudiantes')->pluck('user_id'))
                ->get();

            foreach ($usuarios as $u) {
                DB::table('estudiantes')->insert([
                    'user_id' => $u->id,
                    'codigo_estudiante' => 'EST' . str_pad((string) $u->id, 7, '0', STR_PAD_LEFT),
                    'fecha_nacimiento' => null,
                    'genero' => null,
                    'direccion' => null,
                    'grado' => $u->grado ?? null,
                    'seccion' => $u->seccion ?? null,
                    'estado' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if ($rolDocente) {
            $usuarios = DB::table('users')
                ->where('rol_id', $rolDocente)
                ->whereNotIn('id', DB::table('docentes')->pluck('user_id'))
                ->get();

            foreach ($usuarios as $u) {
                DB::table('docentes')->insert([
                    'user_id' => $u->id,
                    'codigo_docente' => 'DOC' . str_pad((string) $u->id, 5, '0', STR_PAD_LEFT),
                    'especialidad' => null,
                    'profesion' => null,
                    'fecha_ingreso' => null,
                    'estado' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if ($rolPadre) {
            $usuarios = DB::table('users')
                ->where('rol_id', $rolPadre)
                ->whereNotIn('id', DB::table('padres')->pluck('user_id'))
                ->get();

            foreach ($usuarios as $u) {
                DB::table('padres')->insert([
                    'user_id' => $u->id,
                    'ocupacion' => null,
                    'parentesco' => 'padre',
                    'estado' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('estudiantes')->truncate();
        DB::table('docentes')->truncate();
        DB::table('padres')->truncate();
    }
};
