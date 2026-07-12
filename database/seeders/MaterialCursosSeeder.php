<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

/**
 * Garantiza que TODOS los cursos tengan material de estudio:
 * al menos 3 unidades por curso y 3 contenidos por unidad (≈9 por curso).
 *
 * Idempotente: usa updateOrInsert por claves naturales (curso+numero,
 * unidad+titulo), así puede re-ejecutarse sin duplicar.
 */
class MaterialCursosSeeder extends Seeder
{
    /** Plan de unidades por materia (3 unidades, cada una con 3 contenidos). */
    private const PLANES = [
        'Matemática' => [
            ['Números y operaciones', ['Teoría: propiedades de los números', 'Video: resolución de operaciones combinadas', 'Ejercicios propuestos de la unidad']],
            ['Álgebra y ecuaciones', ['Separata: ecuaciones de primer grado', 'Video: planteo de ecuaciones', 'Práctica calificada de álgebra']],
            ['Geometría y medida', ['Teoría: perímetros y áreas', 'Presentación: figuras geométricas', 'Ejercicios de geometría']],
        ],
        'Comunicación' => [
            ['Comprensión lectora', ['Lectura: textos narrativos', 'Video: técnicas de comprensión', 'Cuestionario de comprensión']],
            ['Producción de textos', ['Guía: redacción de párrafos', 'Presentación: conectores lógicos', 'Ejercicio: redacta tu ensayo']],
            ['Expresión oral', ['Teoría: la exposición oral', 'Video: oratoria para escolares', 'Rúbrica de evaluación oral']],
        ],
        'Ciencia y Tecnología' => [
            ['El método científico', ['Teoría: pasos del método científico', 'Video: experimentos escolares', 'Ficha de laboratorio']],
            ['Seres vivos y ecosistemas', ['Separata: cadenas alimenticias', 'Presentación: los ecosistemas del Perú', 'Cuestionario de la unidad']],
            ['Materia y energía', ['Teoría: estados de la materia', 'Video: fuentes de energía', 'Ejercicios de repaso']],
        ],
        'Ciencias Sociales' => [
            ['Historia del Perú', ['Lectura: culturas preincas', 'Video: el Tahuantinsuyo', 'Línea de tiempo para completar']],
            ['Geografía', ['Separata: regiones naturales del Perú', 'Presentación: mapa físico y político', 'Cuestionario de geografía']],
            ['Ciudadanía', ['Teoría: derechos y deberes', 'Video: convivencia democrática', 'Caso práctico de ciudadanía']],
        ],
        'Arte y Cultura' => [
            ['Apreciación artística', ['Teoría: elementos del arte', 'Video: arte peruano contemporáneo', 'Ficha de apreciación de obra']],
            ['Expresión gráfica', ['Guía: técnicas de dibujo', 'Presentación: teoría del color', 'Proyecto: composición libre']],
            ['Música y expresión', ['Teoría: ritmo y melodía', 'Video: instrumentos del Perú', 'Práctica: creación rítmica']],
        ],
        'Educación Física' => [
            ['Condición física', ['Teoría: calentamiento y estiramiento', 'Video: circuito de ejercicios', 'Ficha de autoevaluación física']],
            ['Deportes colectivos', ['Reglamento básico: fútbol y vóley', 'Video: fundamentos técnicos', 'Evaluación práctica de equipo']],
            ['Vida saludable', ['Separata: alimentación del deportista', 'Presentación: hábitos saludables', 'Cuestionario de la unidad']],
        ],
        'Inglés' => [
            ['Everyday vocabulary', ['Worksheet: greetings and introductions', 'Video: common phrases', 'Quiz: vocabulary unit 1']],
            ['Grammar basics', ['Theory: present simple and continuous', 'Presentation: verb to be', 'Exercises: grammar practice']],
            ['Reading and listening', ['Reading: short stories', 'Audio: listening practice', 'Comprehension quiz']],
        ],
    ];

    /** Plan genérico para materias sin plan específico. */
    private const PLAN_GENERICO = [
        ['Fundamentos del curso', ['Teoría: conceptos fundamentales', 'Video introductorio del curso', 'Cuestionario diagnóstico']],
        ['Desarrollo y aplicación', ['Separata: contenidos de la unidad', 'Presentación de la unidad', 'Ejercicios de aplicación']],
        ['Proyecto integrador', ['Guía del proyecto final', 'Video: casos de ejemplo', 'Rúbrica de evaluación']],
    ];

    private const TIPOS = ['texto', 'video', 'ejercicio'];

    /** Recurso externo real (Wikipedia) por unidad, para que "Abrir recurso" funcione en la demo. */
    private const WIKIS = [
        'Matemática' => ['https://es.wikipedia.org/wiki/Número', 'https://es.wikipedia.org/wiki/Ecuación', 'https://es.wikipedia.org/wiki/Geometría'],
        'Comunicación' => ['https://es.wikipedia.org/wiki/Comprensión_lectora', 'https://es.wikipedia.org/wiki/Redacción', 'https://es.wikipedia.org/wiki/Oratoria'],
        'Ciencia y Tecnología' => ['https://es.wikipedia.org/wiki/Método_científico', 'https://es.wikipedia.org/wiki/Ecosistema', 'https://es.wikipedia.org/wiki/Materia'],
        'Ciencias Sociales' => ['https://es.wikipedia.org/wiki/Historia_del_Perú', 'https://es.wikipedia.org/wiki/Geografía_del_Perú', 'https://es.wikipedia.org/wiki/Ciudadanía'],
        'Arte y Cultura' => ['https://es.wikipedia.org/wiki/Arte', 'https://es.wikipedia.org/wiki/Dibujo', 'https://es.wikipedia.org/wiki/Música_del_Perú'],
        'Educación Física' => ['https://es.wikipedia.org/wiki/Aptitud_física', 'https://es.wikipedia.org/wiki/Deporte_de_equipo', 'https://es.wikipedia.org/wiki/Nutrición_deportiva'],
        'Inglés' => ['https://es.wikipedia.org/wiki/Idioma_inglés', 'https://es.wikipedia.org/wiki/Gramática_inglesa', 'https://es.wikipedia.org/wiki/Comprensión_lectora'],
    ];
    private const WIKI_GENERICO = ['https://es.wikipedia.org/wiki/Aprendizaje', 'https://es.wikipedia.org/wiki/Educación_secundaria', 'https://es.wikipedia.org/wiki/Proyecto_educativo'];

    private function textoEstudio(string $titulo, string $unidad, string $materia): string
    {
        return "📚 $titulo\n\n"
            ."En esta sesión de \"$unidad\" del curso de $materia trabajaremos los conceptos clave del tema, "
            ."con ejemplos aplicados al contexto escolar y actividades para reforzar lo aprendido.\n\n"
            ."Objetivos de la sesión:\n"
            ."• Comprender las ideas principales del tema y su vocabulario.\n"
            ."• Aplicar lo aprendido resolviendo los ejercicios propuestos.\n"
            ."• Prepararse para la evaluación de la unidad.\n\n"
            ."Revisa el recurso adjunto y consulta a tu docente cualquier duda por Comunicados.";
    }

    public function run(): void
    {
        $cursos = DB::table('cursos')->get(['id', 'nombre', 'docente_id']);
        $base = Carbon::create(2026, 4, 14);

        foreach ($cursos as $curso) {
            $plan = $this->planPara($curso->nombre);
            $materia = $this->materiaPara($curso->nombre);
            $wikis = self::WIKIS[$materia] ?? self::WIKI_GENERICO;

            foreach ($plan as $i => [$tituloUnidad, $contenidos]) {
                $numero = $i + 1;

                DB::table('unidades')->updateOrInsert(
                    ['curso_id' => $curso->id, 'numero' => $numero],
                    [
                        'titulo' => "Unidad $numero: $tituloUnidad",
                        'descripcion' => "Unidad $numero del curso, periodo 2026-I.",
                        'created_at' => $base,
                        'updated_at' => $base,
                    ]
                );
                $unidadId = DB::table('unidades')
                    ->where('curso_id', $curso->id)->where('numero', $numero)->value('id');

                foreach ($contenidos as $j => $tituloContenido) {
                    DB::table('contenidos')->updateOrInsert(
                        ['unidad_id' => $unidadId, 'titulo' => $tituloContenido],
                        [
                            'tipo' => self::TIPOS[$j % count(self::TIPOS)],
                            'descripcion' => $this->textoEstudio($tituloContenido, $tituloUnidad, $materia),
                            'url' => $wikis[$i % count($wikis)],
                            'recursos' => 1,
                            'subido_por' => $curso->docente_id,
                            'created_at' => $base->copy()->addWeeks($i)->addDays($j),
                            'updated_at' => $base->copy()->addWeeks($i)->addDays($j),
                        ]
                    );
                }
            }
        }

        // Pasada final: contenidos creados por otros seeders o manualmente sin recurso →
        // se les asigna el enlace de su materia para que siempre puedan abrirse.
        $huerfanos = DB::table('contenidos as c')
            ->join('unidades as u', 'u.id', '=', 'c.unidad_id')
            ->join('cursos as cu', 'cu.id', '=', 'u.curso_id')
            ->whereNull('c.url')
            ->get(['c.id', 'cu.nombre']);
        foreach ($huerfanos as $h) {
            $wikis = self::WIKIS[$this->materiaPara($h->nombre)] ?? self::WIKI_GENERICO;
            DB::table('contenidos')->where('id', $h->id)->update(['url' => $wikis[0]]);
        }

        $this->command?->info('Material asegurado: '.
            DB::table('unidades')->count().' unidades, '.
            DB::table('contenidos')->count().' contenidos, '.
            DB::table('contenidos')->whereNull('url')->count().' sin recurso.');
    }

    private function planPara(string $nombreCurso): array
    {
        foreach (self::PLANES as $materia => $plan) {
            if (stripos($nombreCurso, $materia) !== false) {
                return $plan;
            }
        }
        return self::PLAN_GENERICO;
    }

    private function materiaPara(string $nombreCurso): string
    {
        foreach (array_keys(self::PLANES) as $materia) {
            if (stripos($nombreCurso, $materia) !== false) {
                return $materia;
            }
        }
        // Sin plan específico: usa el nombre del curso sin el sufijo de grado.
        return trim(preg_replace('/\s+(1ro|2do|3ro|4to|5to)\s*$/i', '', $nombreCurso));
    }
}
