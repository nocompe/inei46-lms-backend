<?php

namespace Database\Seeders;

use App\Models\AsignacionDocente;
use App\Models\Curso;
use App\Models\Horario;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Crea el plan de estudios completo del colegio:
 * - 7 cursos por sección (Matemática, Comunicación, Ciencia y Tec, Ciencias Sociales, Inglés, Ed. Física, Arte)
 * - 5 grados (1ro a 5to) × 2 secciones (A, B) = 10 secciones
 * - 7 × 10 = 70 cursos en total
 * - Cada curso con docente asignado y 1-2 bloques semanales
 *
 * Idempotente: si ya existe un curso con el mismo código, no lo duplica.
 */
class PlanEstudiosSeeder extends Seeder
{
    public function run(): void
    {
        // Plantilla de materias del año escolar peruano (secundaria)
        // [prefijo_codigo, nombre, descripcion, dia_1, hora_inicio_1, dia_2, hora_inicio_2]
        $materias = [
            ['MAT', 'Matemática',           'Aritmética, álgebra, geometría y estadística', 'lunes',     '08:00', 'miercoles', '08:00'],
            ['COM', 'Comunicación',         'Comprensión lectora, redacción y oratoria',     'lunes',     '09:45', 'miercoles', '09:45'],
            ['CTA', 'Ciencia y Tecnología', 'Biología, física y química',                    'lunes',     '11:30', 'miercoles', '11:30'],
            ['CSO', 'Ciencias Sociales',    'Historia, geografía y economía',                'martes',    '08:00', 'jueves',    '08:00'],
            ['ING', 'Inglés',               'Comunicación en idioma extranjero',             'martes',    '09:45', 'jueves',    '09:45'],
            ['EFI', 'Educación Física',     'Actividad física, deporte y salud',             'martes',    '11:30', null,        null],
            ['ART', 'Arte y Cultura',       'Apreciación y creación artística',              'jueves',    '11:30', null,        null],
        ];

        $grados = ['1ro', '2do', '3ro', '4to', '5to'];
        $secciones = ['A', 'B'];

        // Docentes disponibles (rotamos entre ellos por materia)
        $docentes = User::whereHas('rol', fn ($q) => $q->where('nombre', 'docente'))
            ->orderBy('id')->get();

        if ($docentes->isEmpty()) {
            $this->command->error('No hay docentes registrados. Ejecuta DatabaseSeeder primero.');
            return;
        }

        $aulasPorGrado = [
            '1ro' => '101', '2do' => '201', '3ro' => '301',
            '4to' => '401', '5to' => '501',
        ];

        $totalCreados = 0;
        $totalExistian = 0;

        foreach ($grados as $iGrado => $grado) {
            foreach ($secciones as $iSec => $seccion) {
                $aulaBase = $aulasPorGrado[$grado].$seccion; // 101A, 201B, etc.

                foreach ($materias as $iMat => [$prefijo, $nombreMat, $desc, $dia1, $hora1, $dia2, $hora2]) {
                    $codigo = $prefijo.($iGrado + 1).$seccion; // MAT1A, COM3B, etc.

                    // Asignar docente rotando por materia + grado
                    $docente = $docentes[($iMat + $iGrado) % $docentes->count()];

                    $existia = Curso::where('codigo', $codigo)->exists();
                    $curso = Curso::firstOrCreate(
                        ['codigo' => $codigo],
                        [
                            'nombre' => "$nombreMat $grado",
                            'descripcion' => $desc,
                            'grado' => $grado,
                            'seccion' => $seccion,
                            'docente_id' => $docente->id,
                            'periodo' => '2026-I',
                            'estado' => true,
                        ]
                    );

                    if ($existia) {
                        $totalExistian++;
                        continue;
                    }
                    $totalCreados++;

                    // Crear asignación docente con horarios
                    $asig = AsignacionDocente::firstOrCreate(
                        ['id_docente' => $docente->id, 'id_curso' => $curso->id, 'periodo' => '2026-I'],
                        [
                            'aula' => $aulaBase,
                            'fecha_asignacion' => Carbon::create(2026, 3, 1),
                            'estado' => 'activa',
                        ]
                    );

                    // Bloque 1 (siempre)
                    Horario::firstOrCreate(
                        ['id_asignacion' => $asig->id_asignacion, 'dia_semana' => $dia1, 'hora_inicio' => $hora1.':00'],
                        [
                            'hora_fin' => self::sumar90Min($hora1).':00',
                            'aula' => $aulaBase,
                        ]
                    );

                    // Bloque 2 (si la materia tiene 2 bloques)
                    if ($dia2 && $hora2) {
                        Horario::firstOrCreate(
                            ['id_asignacion' => $asig->id_asignacion, 'dia_semana' => $dia2, 'hora_inicio' => $hora2.':00'],
                            [
                                'hora_fin' => self::sumar90Min($hora2).':00',
                                'aula' => $aulaBase,
                            ]
                        );
                    }
                }
            }
        }

        $this->command->info("PlanEstudiosSeeder completado:");
        $this->command->info("  - Cursos creados: $totalCreados");
        $this->command->info("  - Cursos que ya existían: $totalExistian");
        $this->command->info("  - Total esperado: ".(count($grados) * count($secciones) * count($materias)));
    }

    /**
     * Suma 90 minutos a una hora "HH:MM" y devuelve "HH:MM".
     */
    private static function sumar90Min(string $hora): string
    {
        [$h, $m] = explode(':', $hora);
        $total = ((int) $h) * 60 + ((int) $m) + 90;
        $horas = (int) floor($total / 60);
        $minutos = $total % 60;
        return sprintf('%02d:%02d', $horas, $minutos);
    }
}
