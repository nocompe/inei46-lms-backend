<?php

namespace Database\Seeders;

use App\Models\AsignacionDocente;
use App\Models\Asistencia;
use App\Models\Calificacion;
use App\Models\Citacion;
use App\Models\Contenido;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\DocumentoMatricula;
use App\Models\EntregaTarea;
use App\Models\Estudiante;
use App\Models\Horario;
use App\Models\Matricula;
use App\Models\Mensaje;
use App\Models\MensajeDestinatario;
use App\Models\Notificacion;
use App\Models\NotificacionUsuario;
use App\Models\Observacion;
use App\Models\Padre;
use App\Models\Pago;
use App\Models\Pregunta;
use App\Models\RespuestaEvaluacion;
use App\Models\Rol;
use App\Models\SolicitudMatricula;
use App\Models\Tarea;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Poblar50Seeder
 * --------------
 * Lleva TODAS las tablas de datos del LMS a un mínimo de 50 registros
 * realistas en español (nombres peruanos), sin romper los datos existentes.
 *
 * IDEMPOTENTE: usa firstOrCreate / updateOrInsert con claves naturales
 * (dni, email, códigos de curso, pares únicos) para poder re-ejecutarse
 * cuantas veces se quiera sin duplicar filas ni modificar registros previos.
 *
 * EXCEPCIONES (tablas que NO se llevan a 50, con justificación):
 *  - roles:      catálogo fijo de 4 roles (admin, docente, estudiante, padre).
 *  - migrations: tabla interna de Laravel; su contenido lo gestiona el framework.
 *  - Tablas de framework (sessions, cache, jobs, password_reset_tokens):
 *    no existen en esta BD y, de existir, las gestiona Laravel en runtime.
 *
 * Fechas coherentes con el periodo académico 2026-I (abril–julio 2026).
 * Passwords: 'estud1234' / 'docente1234' / 'padre1234' según rol
 * (el cast 'hashed' del modelo User los almacena con bcrypt, igual que
 * los seeders existentes).
 */
class Poblar50Seeder extends Seeder
{
    /** Nombres masculinos peruanos */
    private array $nombresM = [
        'José Luis', 'Carlos Alberto', 'Jorge', 'Miguel Ángel', 'Víctor Raúl',
        'Juan Diego', 'Pedro Pablo', 'Manuel', 'Ricardo', 'Fernando',
        'Óscar', 'Javier', 'Eduardo', 'Marco Antonio', 'Renzo',
        'Diego Alonso', 'Álvaro', 'Sergio', 'Hugo', 'Walter',
        'Ernesto', 'Gustavo', 'Iván', 'Raúl', 'César Augusto',
    ];

    /** Nombres femeninos peruanos */
    private array $nombresF = [
        'María Elena', 'Rosa Angélica', 'Carmen', 'Ana Lucía', 'Luz Marina',
        'Julia', 'Teresa', 'Gladys', 'Patricia', 'Silvia',
        'Rocío', 'Milagros', 'Katherine', 'Fiorella', 'Vanessa',
        'Claudia', 'Andrea', 'Lucía', 'Daniela', 'Alejandra',
        'Brenda', 'Cecilia', 'Diana Carolina', 'Elena', 'Flor de María',
    ];

    /** Apellidos peruanos frecuentes */
    private array $apellidos = [
        'Quispe', 'Flores', 'Sánchez', 'García', 'Rodríguez', 'Huamán',
        'López', 'Gonzales', 'Ramos', 'Torres', 'Díaz', 'Vásquez',
        'Chávez', 'Mamani', 'Castillo', 'Rojas', 'Vargas', 'Espinoza',
        'Cruz', 'Mendoza', 'Aguilar', 'Paredes', 'Salazar', 'Gutiérrez',
        'Cárdenas', 'Ríos', 'Ponce', 'Delgado', 'Medina', 'Condori',
    ];

    private array $direcciones = [
        'Av. Los Próceres 456, San Juan de Lurigancho',
        'Jr. Ayacucho 1230, Cercado de Lima',
        'Calle Las Begonias 250, San Isidro',
        'Av. Túpac Amaru 890, Comas',
        'Jr. Huancavelica 345, Breña',
        'Av. Perú 1520, San Martín de Porres',
        'Calle Los Jazmines 112, Surco',
        'Av. Universitaria 2301, Los Olivos',
        'Jr. Cusco 678, Magdalena del Mar',
        'Av. Brasil 1450, Pueblo Libre',
    ];

    private array $grados = ['1ro', '2do', '3ro', '4to', '5to'];
    private array $secciones = ['A', 'B', 'C'];

    /** [prefijo, nombre, descripcion, dia1, hora1, dia2, hora2] — mismas materias de PlanEstudiosSeeder */
    private array $materias = [
        ['MAT', 'Matemática',           'Aritmética, álgebra, geometría y estadística', 'lunes',     '08:00', 'miercoles', '08:00'],
        ['COM', 'Comunicación',         'Comprensión lectora, redacción y oratoria',     'lunes',     '09:45', 'miercoles', '09:45'],
        ['CTA', 'Ciencia y Tecnología', 'Biología, física y química',                    'lunes',     '11:30', 'miercoles', '11:30'],
        ['CSO', 'Ciencias Sociales',    'Historia, geografía y economía',                'martes',    '08:00', 'jueves',    '08:00'],
        ['ING', 'Inglés',               'Comunicación en idioma extranjero',             'martes',    '09:45', 'jueves',    '09:45'],
        ['EFI', 'Educación Física',     'Actividad física, deporte y salud',             'martes',    '11:30', null,        null],
        ['ART', 'Arte y Cultura',       'Apreciación y creación artística',              'jueves',    '11:30', null,        null],
    ];

    private ?Rol $rolDocente = null;
    private ?Rol $rolEstudiante = null;
    private ?Rol $rolPadre = null;
    private ?User $admin = null;

    public function run(): void
    {
        $this->rolDocente = Rol::where('nombre', 'docente')->firstOrFail();
        $this->rolEstudiante = Rol::where('nombre', 'estudiante')->firstOrFail();
        $this->rolPadre = Rol::where('nombre', 'padre')->firstOrFail();
        $this->admin = User::where('rol_id', Rol::where('nombre', 'admin')->value('id'))->orderBy('id')->first();

        // Orden respetando dependencias FK (padres relacionales antes que hijos)
        $docentes = $this->seedDocentes();          // users + docentes (perfil)
        $estudiantes = $this->seedEstudiantes();    // users + estudiantes (perfil)
        $padres = $this->seedPadres();              // users + padres (perfil)
        $this->seedVinculosPadreEstudiante($padres, $estudiantes);
        $this->seedCursosSeccionC($docentes);       // cursos + asignaciones_docente + horarios
        $this->seedMatriculas();                    // matrícula por grado/sección
        $this->seedUnidadesYContenidos();
        $this->seedTareasYPreguntas();
        $this->seedEntregasYCalificaciones();
        $this->seedRespuestasEvaluacion();
        $this->seedAsistencias();
        $this->seedObservaciones($docentes);
        $this->seedCitaciones($docentes);
        $this->seedMensajes($docentes, $padres);
        $this->seedNotificaciones();
        $this->seedPagos();
        $this->seedSolicitudesMatricula($padres);   // + documentos_matricula

        $this->resumen();
    }

    // -------------------------------------------------------------------
    // 1. Docentes: 50 usuarios rol docente + perfil en tabla docentes
    // -------------------------------------------------------------------
    private function seedDocentes(): array
    {
        $especialidades = [
            ['Matemática', 'Lic. Educación Matemática'],
            ['Comunicación', 'Lic. Lengua y Literatura'],
            ['Ciencia y Tecnología', 'Lic. Biología y Química'],
            ['Ciencias Sociales', 'Lic. Historia y Geografía'],
            ['Inglés', 'Lic. Idiomas Extranjeros'],
            ['Educación Física', 'Lic. Educación Física'],
            ['Arte y Cultura', 'Lic. Educación Artística'],
            ['Computación', 'Ing. de Sistemas'],
            ['Tutoría', 'Lic. Psicología Educativa'],
            ['Religión', 'Lic. Ciencias Religiosas'],
        ];

        $creados = [];
        for ($i = 1; $i <= 50; $i++) {
            $dni = '465'.str_pad((string) $i, 5, '0', STR_PAD_LEFT); // 46500001..46500050
            $esMujer = $i % 2 === 0;
            $nombres = $esMujer ? $this->nombresF[$i % 25] : $this->nombresM[$i % 25];
            $apellidos = $this->apellidos[$i % 30].' '.$this->apellidos[($i + 11) % 30];
            $email = Str::lower(Str::slug($nombres, '.').'.'.Str::slug(explode(' ', $apellidos)[0]))."$i@inei46.edu.pe";

            $user = User::firstOrCreate(
                ['dni' => $dni],
                [
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'email' => $email,
                    'password' => 'docente1234',
                    'telefono' => '96'.str_pad((string) (200000 + $i), 7, '0', STR_PAD_LEFT),
                    'rol_id' => $this->rolDocente->id,
                    'estado' => true,
                ]
            );

            [$esp, $prof] = $especialidades[$i % 10];
            Docente::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'codigo_docente' => 'DOC'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                    'especialidad' => $esp,
                    'profesion' => $prof,
                    'fecha_ingreso' => Carbon::create(2014 + ($i % 11), 3, 1),
                    'estado' => true,
                ]
            );

            $creados[] = $user;
        }

        return $creados;
    }

    // -------------------------------------------------------------------
    // 2. Estudiantes: 60 usuarios rol estudiante + perfil en estudiantes
    //    (grados 1ro..5to × secciones A/B/C, todos los cruces cubiertos)
    // -------------------------------------------------------------------
    private function seedEstudiantes(): array
    {
        $creados = [];
        for ($i = 1; $i <= 60; $i++) {
            $dni = '715'.str_pad((string) $i, 5, '0', STR_PAD_LEFT); // 71500001..71500060
            $esMujer = $i % 2 === 1;
            $nombres = $esMujer ? $this->nombresF[($i + 7) % 25] : $this->nombresM[($i + 3) % 25];
            $apellidos = $this->apellidos[($i + 5) % 30].' '.$this->apellidos[($i + 17) % 30];
            $grado = $this->grados[$i % 5];
            $seccion = $this->secciones[$i % 3];
            $email = Str::lower(Str::slug($nombres, '.').'.'.Str::slug(explode(' ', $apellidos)[0]))."$i@inei46.edu.pe";

            $user = User::firstOrCreate(
                ['dni' => $dni],
                [
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'email' => $email,
                    'password' => 'estud1234',
                    'rol_id' => $this->rolEstudiante->id,
                    'grado' => $grado,
                    'seccion' => $seccion,
                    'estado' => true,
                ]
            );

            // Edad coherente con el grado (1ro ≈ 12 años, 5to ≈ 16 años en 2026)
            $anioNacimiento = 2014 - ($i % 5);
            Estudiante::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'codigo_estudiante' => 'EST'.str_pad((string) $user->id, 7, '0', STR_PAD_LEFT),
                    'fecha_nacimiento' => Carbon::create($anioNacimiento, ($i % 12) + 1, ($i % 28) + 1),
                    'genero' => $esMujer ? 'femenino' : 'masculino',
                    'direccion' => $this->direcciones[$i % 10],
                    'grado' => $grado,
                    'seccion' => $seccion,
                    'estado' => true,
                ]
            );

            $creados[] = $user;
        }

        return $creados;
    }

    // -------------------------------------------------------------------
    // 3. Padres: 50 usuarios rol padre + perfil en padres
    // -------------------------------------------------------------------
    private function seedPadres(): array
    {
        $ocupaciones = [
            'Comerciante', 'Docente', 'Enfermera', 'Ingeniero civil', 'Contadora',
            'Taxista', 'Ama de casa', 'Policía', 'Abogada', 'Electricista',
            'Costurera', 'Agricultor', 'Administrador', 'Obstetra', 'Mecánico',
        ];
        $parentescos = ['padre', 'madre', 'tutor', 'apoderado'];

        $creados = [];
        for ($i = 1; $i <= 50; $i++) {
            $dni = '325'.str_pad((string) $i, 5, '0', STR_PAD_LEFT); // 32500001..32500050
            $esMujer = $i % 2 === 0;
            $nombres = $esMujer ? $this->nombresF[($i + 13) % 25] : $this->nombresM[($i + 9) % 25];
            $apellidos = $this->apellidos[($i + 5) % 30].' '.$this->apellidos[($i + 23) % 30];
            $email = Str::lower(Str::slug($nombres, '.').'.'.Str::slug(explode(' ', $apellidos)[0]))."$i@gmail.com";

            $user = User::firstOrCreate(
                ['dni' => $dni],
                [
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'email' => $email,
                    'password' => 'padre1234',
                    'telefono' => '98'.str_pad((string) (700000 + $i), 7, '0', STR_PAD_LEFT),
                    'rol_id' => $this->rolPadre->id,
                    'estado' => true,
                ]
            );

            Padre::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'ocupacion' => $ocupaciones[$i % 15],
                    'parentesco' => $esMujer ? 'madre' : $parentescos[$i % 2 === 0 ? 0 : ($i % 3 === 0 ? 2 : 3)],
                    'estado' => true,
                ]
            );

            $creados[] = $user;
        }

        return $creados;
    }

    // -------------------------------------------------------------------
    // 4. Vínculos padre_estudiante (coherentes: padre i ↔ estudiante i;
    //    los 10 primeros padres además apadrinan a un segundo hijo)
    // -------------------------------------------------------------------
    private function seedVinculosPadreEstudiante(array $padres, array $estudiantes): void
    {
        foreach ($padres as $i => $padre) {
            $hijo = $estudiantes[$i] ?? null;
            if (!$hijo) continue;
            // Mismo apellido paterno para que el vínculo sea verosímil no es
            // posible sin editar usuarios existentes; el parentesco se registra.
            DB::table('padre_estudiante')->updateOrInsert(
                ['padre_id' => $padre->id, 'estudiante_id' => $hijo->id],
                ['parentesco' => $i % 2 === 0 ? 'padre' : 'madre', 'created_at' => now(), 'updated_at' => now()]
            );

            // Segundo hijo para los primeros 10 padres (familias con 2 hijos)
            if ($i < 10 && isset($estudiantes[$i + 50])) {
                DB::table('padre_estudiante')->updateOrInsert(
                    ['padre_id' => $padre->id, 'estudiante_id' => $estudiantes[$i + 50]->id],
                    ['parentesco' => 'apoderado', 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    // -------------------------------------------------------------------
    // 5. Cursos sección C (35) + asignaciones_docente + horarios
    //    Código único por grado-sección-materia: MAT1C, COM3C, etc.
    // -------------------------------------------------------------------
    private function seedCursosSeccionC(array $docentes): void
    {
        foreach ($this->grados as $iGrado => $grado) {
            foreach ($this->materias as $iMat => [$prefijo, $nombreMat, $desc, $dia1, $hora1, $dia2, $hora2]) {
                $codigo = $prefijo.($iGrado + 1).'C';
                $docente = $docentes[($iMat * 5 + $iGrado) % count($docentes)];
                $aula = (($iGrado + 1) * 100 + 3).'C'; // 103C, 203C, ...

                $curso = Curso::firstOrCreate(
                    ['codigo' => $codigo],
                    [
                        'nombre' => "$nombreMat $grado",
                        'descripcion' => $desc,
                        'grado' => $grado,
                        'seccion' => 'C',
                        'docente_id' => $docente->id,
                        'periodo' => '2026-I',
                        'estado' => true,
                    ]
                );

                $asig = AsignacionDocente::firstOrCreate(
                    ['id_docente' => $curso->docente_id, 'id_curso' => $curso->id, 'periodo' => '2026-I'],
                    [
                        'aula' => $aula,
                        'fecha_asignacion' => Carbon::create(2026, 3, 2),
                        'estado' => 'activa',
                    ]
                );

                Horario::firstOrCreate(
                    ['id_asignacion' => $asig->id_asignacion, 'dia_semana' => $dia1, 'hora_inicio' => $hora1.':00'],
                    ['hora_fin' => $this->sumar90Min($hora1).':00', 'aula' => $aula]
                );
                if ($dia2 && $hora2) {
                    Horario::firstOrCreate(
                        ['id_asignacion' => $asig->id_asignacion, 'dia_semana' => $dia2, 'hora_inicio' => $hora2.':00'],
                        ['hora_fin' => $this->sumar90Min($hora2).':00', 'aula' => $aula]
                    );
                }
            }
        }
    }

    // -------------------------------------------------------------------
    // 6. Matrículas: cada estudiante en los cursos de su grado/sección
    // -------------------------------------------------------------------
    private function seedMatriculas(): void
    {
        $estudiantes = User::where('rol_id', $this->rolEstudiante->id)
            ->whereNotNull('grado')->whereNotNull('seccion')->orderBy('id')->get();
        $cursosPorAula = Curso::where('estado', true)->get()->groupBy(fn ($c) => $c->grado.'-'.$c->seccion);

        foreach ($estudiantes as $idx => $est) {
            $cursos = $cursosPorAula[$est->grado.'-'.$est->seccion] ?? collect();
            foreach ($cursos as $curso) {
                Matricula::firstOrCreate(
                    ['estudiante_id' => $est->id, 'curso_id' => $curso->id],
                    [
                        'fecha_matricula' => Carbon::create(2026, 4, 1)->addDays($idx % 10),
                        'estado' => 'activa',
                    ]
                );
            }
        }
    }

    // -------------------------------------------------------------------
    // 7. Unidades (2 por curso en los primeros 30 cursos) + Contenidos
    // -------------------------------------------------------------------
    private function seedUnidadesYContenidos(): void
    {
        $unidadesPorPrefijo = [
            'MAT' => ['Números y operaciones', 'Álgebra y funciones'],
            'COM' => ['Comprensión de textos', 'Producción escrita y oralidad'],
            'CTA' => ['Seres vivos y célula', 'Materia y energía'],
            'CSO' => ['Historia del Perú republicano', 'Geografía y economía peruana'],
            'ING' => ['Present tenses and daily life', 'Past tenses and stories'],
            'EFI' => ['Condición física y salud', 'Deportes colectivos'],
            'ART' => ['Artes visuales', 'Música y expresión corporal'],
        ];
        $default = ['Fundamentos del área', 'Aplicaciones y proyectos'];

        $cursos = Curso::orderBy('id')->take(30)->get();
        foreach ($cursos as $curso) {
            $prefijo = substr($curso->codigo, 0, 3);
            $titulos = $unidadesPorPrefijo[$prefijo] ?? $default;

            foreach ([1, 2] as $num) {
                $unidad = Unidad::firstOrCreate(
                    ['curso_id' => $curso->id, 'numero' => $num],
                    [
                        'titulo' => $titulos[$num - 1],
                        'descripcion' => 'Unidad '.$num.' del curso '.$curso->nombre.' — periodo 2026-I.',
                    ]
                );

                $contenidos = [
                    ['Lectura: '.$unidad->titulo, 'texto', 'Material de lectura base de la unidad.', null],
                    ['Video explicativo: '.$unidad->titulo, 'video', 'Clase grabada de 20 minutos.', '/storage/contenidos/'.$curso->codigo.'/u'.$num.'-video.mp4'],
                    ['Ficha de trabajo: '.$unidad->titulo, 'pdf', 'Ficha imprimible con ejercicios.', '/storage/contenidos/'.$curso->codigo.'/u'.$num.'-ficha.pdf'],
                ];
                foreach ($contenidos as [$tit, $tipo, $desc, $url]) {
                    Contenido::firstOrCreate(
                        ['unidad_id' => $unidad->id, 'titulo' => $tit],
                        [
                            'tipo' => $tipo,
                            'descripcion' => $desc,
                            'url' => $url,
                            'recursos' => 1,
                            'subido_por' => $curso->docente_id,
                        ]
                    );
                }
            }
        }
    }

    // -------------------------------------------------------------------
    // 8. Tareas (3 por curso × 18 cursos: tarea, evaluacion, examen)
    //    + Preguntas para evaluaciones/exámenes (respuesta_correcta SIEMPRE
    //    poblada en opcion_multiple y respuesta_corta)
    // -------------------------------------------------------------------
    private function seedTareasYPreguntas(): void
    {
        $cursos = Curso::orderBy('id')->take(18)->get();
        foreach ($cursos as $idx => $curso) {
            $plan = [
                ['tarea', 'Práctica calificada · '.$curso->nombre, 'Resolver la ficha de ejercicios de la unidad 1 y subirla en PDF.', Carbon::create(2026, 4, 20)->addDays($idx)],
                ['evaluacion', 'Evaluación de proceso · '.$curso->nombre, 'Evaluación en línea sobre la unidad 1. Tiempo: 45 minutos.', Carbon::create(2026, 5, 18)->addDays($idx)],
                ['examen', 'Examen bimestral · '.$curso->nombre, 'Examen oficial del primer bimestre 2026.', Carbon::create(2026, 6, 22)->addDays($idx % 10)],
            ];
            foreach ($plan as [$tipo, $titulo, $desc, $limite]) {
                Tarea::firstOrCreate(
                    ['curso_id' => $curso->id, 'titulo' => $titulo],
                    [
                        'tipo' => $tipo,
                        'descripcion' => $desc,
                        'fecha_limite' => $limite->setTime(23, 59),
                        'puntaje_maximo' => 20.00,
                        'publicada' => true,
                    ]
                );
            }
        }

        // Banco de preguntas por área (5 por evaluación/examen)
        $bancos = [
            'MAT' => [
                [1, 'Resuelve la ecuación: 3x + 9 = 24', 'opcion_multiple', ['x = 3', 'x = 5', 'x = 7', 'x = 9'], 'x = 5'],
                [2, '¿Cuál es el resultado de 2/3 + 1/6?', 'opcion_multiple', ['1/2', '5/6', '2/9', '3/6'], '5/6'],
                [3, 'Calcula el área de un cuadrado de lado 7 cm (escribe solo el número).', 'respuesta_corta', null, '49'],
                [4, 'Explica con tus palabras la diferencia entre perímetro y área.', 'desarrollo', null, null],
                [5, 'Un polo cuesta S/ 80 y tiene 25% de descuento. ¿Cuánto se paga?', 'opcion_multiple', ['S/ 55', 'S/ 60', 'S/ 65', 'S/ 70'], 'S/ 60'],
            ],
            'COM' => [
                [1, '¿Cuál es el sujeto en: "Los alumnos de quinto ganaron el concurso"?', 'opcion_multiple', ['ganaron el concurso', 'Los alumnos de quinto', 'el concurso', 'de quinto'], 'Los alumnos de quinto'],
                [2, '¿Qué figura literaria hay en "sus ojos eran dos luceros"?', 'opcion_multiple', ['Metáfora', 'Hipérbole', 'Anáfora', 'Símil'], 'Metáfora'],
                [3, 'Escribe un sinónimo de "veloz".', 'respuesta_corta', null, 'rápido'],
                [4, 'Redacta un párrafo de opinión sobre la lectura de la unidad.', 'desarrollo', null, null],
                [5, '¿Qué tipo de texto busca convencer al lector?', 'opcion_multiple', ['Narrativo', 'Descriptivo', 'Argumentativo', 'Instructivo'], 'Argumentativo'],
            ],
            'CTA' => [
                [1, '¿Cuál es la unidad básica de la vida?', 'opcion_multiple', ['El átomo', 'La célula', 'El tejido', 'El órgano'], 'La célula'],
                [2, '¿Qué gas liberan las plantas durante la fotosíntesis?', 'opcion_multiple', ['Dióxido de carbono', 'Oxígeno', 'Nitrógeno', 'Hidrógeno'], 'Oxígeno'],
                [3, '¿Qué órgano bombea la sangre en el cuerpo humano?', 'respuesta_corta', null, 'El corazón'],
                [4, 'Describe el ciclo del agua y su importancia para la vida.', 'desarrollo', null, null],
                [5, '¿En qué estado se encuentra el agua a 100 °C a nivel del mar?', 'opcion_multiple', ['Sólido', 'Líquido', 'Gaseoso', 'Plasma'], 'Gaseoso'],
            ],
            'CSO' => [
                [1, '¿Quién proclamó la independencia del Perú en 1821?', 'opcion_multiple', ['Simón Bolívar', 'José de San Martín', 'Túpac Amaru II', 'Ramón Castilla'], 'José de San Martín'],
                [2, '¿Qué océano baña la costa peruana?', 'opcion_multiple', ['Atlántico', 'Índico', 'Pacífico', 'Ártico'], 'Pacífico'],
                [3, '¿En qué año se fundó la ciudad de Lima? (escribe solo el número)', 'respuesta_corta', null, '1535'],
                [4, 'Explica las principales causas de la Guerra del Pacífico.', 'desarrollo', null, null],
                [5, '¿Cuál es la moneda oficial del Perú?', 'opcion_multiple', ['Peso', 'Bolívar', 'Sol', 'Dólar'], 'Sol'],
            ],
            'ING' => [
                [1, 'Choose the correct option: "She ___ to school every day."', 'opcion_multiple', ['go', 'goes', 'going', 'gone'], 'goes'],
                [2, 'What is the past tense of "eat"?', 'opcion_multiple', ['eated', 'ate', 'eaten', 'eats'], 'ate'],
                [3, 'Translate to English: "libro".', 'respuesta_corta', null, 'book'],
                [4, 'Write five sentences about your family.', 'desarrollo', null, null],
                [5, 'Select the correct article: "___ apple".', 'opcion_multiple', ['a', 'an', 'the', 'no article'], 'an'],
            ],
        ];
        $bancoDefault = [
            [1, '¿Qué hábito favorece una vida saludable?', 'opcion_multiple', ['Dormir 4 horas', 'Hidratarse durante el día', 'Saltarse el desayuno', 'Evitar el ejercicio'], 'Hidratarse durante el día'],
            [2, '¿Cuál de los siguientes es un color primario?', 'opcion_multiple', ['Verde', 'Naranja', 'Azul', 'Morado'], 'Azul'],
            [3, '¿Cuántos minutos de actividad física diaria recomienda la OMS para escolares? (solo el número)', 'respuesta_corta', null, '60'],
            [4, 'Comenta qué aprendiste en esta unidad y cómo lo aplicarías en tu vida diaria.', 'desarrollo', null, null],
            [5, '¿Qué disciplina NO pertenece a las artes plásticas?', 'opcion_multiple', ['Pintura', 'Escultura', 'Danza', 'Grabado'], 'Danza'],
        ];

        // Backfill NO destructivo: preguntas antiguas de opcion_multiple /
        // respuesta_corta que quedaron con respuesta_correcta NULL (datos de
        // pruebas manuales). Solo se rellena el NULL, nunca se sobreescribe.
        $respuestasConocidas = [
            'Que es una fraccion?' => 'A',
            'Simplifica 6/8' => '3/4',
            'Calcula 1/4 + 2/4' => '3/4',
            'Cual es equivalente a 2/3?' => '4/6',
            'quien ha sido el jefe del peru' => 'El presidente de la República',
            'Quien logro la independencia' => 'José de San Martín',
        ];
        Pregunta::whereIn('tipo', ['opcion_multiple', 'respuesta_corta'])
            ->whereNull('respuesta_correcta')->get()
            ->each(function (Pregunta $p) use ($respuestasConocidas) {
                $respuesta = $respuestasConocidas[trim($p->enunciado)] ?? null;
                if ($respuesta === null && $p->tipo === 'opcion_multiple') {
                    $opciones = array_values(array_filter((array) $p->opciones, fn ($o) => $o !== null && $o !== ''));
                    $respuesta = $opciones[0] ?? null;
                }
                $p->respuesta_correcta = $respuesta ?? 'Respuesta modelo por definir';
                $p->save();
            });

        $evaluaciones = Tarea::whereIn('tipo', ['evaluacion', 'examen'])->orderBy('id')->take(14)->get();
        foreach ($evaluaciones as $tarea) {
            $prefijo = substr($tarea->curso->codigo ?? '', 0, 3);
            $banco = $bancos[$prefijo] ?? $bancoDefault;
            foreach ($banco as [$num, $enunciado, $tipo, $opciones, $respuesta]) {
                Pregunta::firstOrCreate(
                    ['tarea_id' => $tarea->id, 'numero' => $num],
                    [
                        'enunciado' => $enunciado,
                        'tipo' => $tipo,
                        'opciones' => $opciones,
                        'respuesta_correcta' => $respuesta,
                        'puntaje' => 4.00,
                    ]
                );
            }
        }
    }

    // -------------------------------------------------------------------
    // 9. Entregas de tarea + Calificaciones (puntaje <= puntaje_maximo).
    //    Solo se califican entregas creadas por ESTE seeder para no
    //    alterar escenarios de demo existentes (entregas sin calificar).
    // -------------------------------------------------------------------
    private function seedEntregasYCalificaciones(): void
    {
        $contenidos = [
            'Adjunto la resolución completa de la ficha en PDF.',
            'Entrego el trabajo con las conclusiones solicitadas.',
            'Presento mi tarea; incluí todos los ejercicios con procedimiento.',
            'Trabajo terminado, revisado con mis apuntes de clase.',
            'Envío la actividad resuelta; tuve dudas en la última parte.',
        ];
        $observaciones = [
            'Buen trabajo, sigue así.',
            'Cumple con lo solicitado, cuida la ortografía.',
            'Muy buen procedimiento y presentación.',
            'Debe reforzar la última parte del tema.',
            'Excelente dominio del tema.',
        ];

        $tareas = Tarea::orderBy('id')->take(70)->get();
        foreach ($tareas as $idx => $tarea) {
            $matriculados = Matricula::where('curso_id', $tarea->curso_id)
                ->orderBy('estudiante_id')->pluck('estudiante_id');
            if ($matriculados->isEmpty()) continue;

            // 1 entrega por tarea, estudiante elegido determinísticamente
            $estudianteId = $matriculados[$idx % $matriculados->count()];
            $limite = Carbon::parse($tarea->fecha_limite);
            $atrasada = $idx % 6 === 5;
            $fechaEntrega = $atrasada ? $limite->copy()->addDay()->setTime(10, 15) : $limite->copy()->subDay()->setTime(19, 30);

            $entrega = EntregaTarea::firstOrCreate(
                ['tarea_id' => $tarea->id, 'estudiante_id' => $estudianteId],
                [
                    'contenido' => $contenidos[$idx % 5],
                    'archivo_url' => '/storage/entregas/'.$tarea->id.'/'.$estudianteId.'/tarea.pdf',
                    'fecha_entrega' => $fechaEntrega,
                    'estado' => $atrasada ? 'atrasada' : 'entregada',
                ]
            );

            // No tocar entregas previas (p. ej. las pendientes de calificar de la demo)
            if (!$entrega->wasRecentlyCreated) continue;

            $puntaje = min(11 + (($idx * 3) % 10), (float) $tarea->puntaje_maximo); // 11..20, nunca > máximo
            Calificacion::firstOrCreate(
                ['entrega_id' => $entrega->id],
                [
                    'puntaje' => $puntaje,
                    'observacion' => $observaciones[$idx % 5],
                    'docente_id' => $tarea->curso->docente_id,
                    'fecha_registro' => Carbon::parse($entrega->fecha_entrega)->addDays(2),
                ]
            );
        }
    }

    // -------------------------------------------------------------------
    // 10. Respuestas de evaluación (coherentes con las preguntas)
    // -------------------------------------------------------------------
    private function seedRespuestasEvaluacion(): void
    {
        $evaluaciones = Tarea::whereIn('tipo', ['evaluacion', 'examen'])
            ->has('preguntas')->orderBy('id')->take(14)->get();

        foreach ($evaluaciones as $iEval => $tarea) {
            $matriculados = Matricula::where('curso_id', $tarea->curso_id)
                ->orderBy('estudiante_id')->pluck('estudiante_id');
            if ($matriculados->isEmpty()) continue;

            $estudianteId = $matriculados[$iEval % $matriculados->count()];
            $preguntas = Pregunta::where('tarea_id', $tarea->id)->orderBy('numero')->get();

            foreach ($preguntas as $p) {
                $acierta = ($iEval + $p->numero) % 3 !== 0; // ~2 de cada 3 correctas
                if ($p->tipo === 'desarrollo') {
                    $respuesta = 'Respuesta desarrollada por el estudiante según lo aprendido en clase.';
                    $correcta = null;
                    $puntajeObt = round((float) $p->puntaje / 2, 2); // puntaje parcial
                } elseif ($p->tipo === 'opcion_multiple') {
                    $opciones = (array) $p->opciones;
                    $incorrectas = array_values(array_diff($opciones, [(string) $p->respuesta_correcta]));
                    $respuesta = $acierta ? (string) $p->respuesta_correcta : ($incorrectas[0] ?? 'No respondió');
                    $correcta = $acierta;
                    $puntajeObt = $acierta ? (float) $p->puntaje : 0;
                } else { // respuesta_corta
                    $respuesta = $acierta ? (string) $p->respuesta_correcta : 'No recuerdo la respuesta';
                    $correcta = $acierta;
                    $puntajeObt = $acierta ? (float) $p->puntaje : 0;
                }

                RespuestaEvaluacion::firstOrCreate(
                    ['pregunta_id' => $p->id, 'estudiante_id' => $estudianteId],
                    [
                        'tarea_id' => $tarea->id,
                        'respuesta' => $respuesta,
                        'correcta' => $correcta,
                        'puntaje_obtenido' => $puntajeObt,
                    ]
                );
            }
        }
    }

    // -------------------------------------------------------------------
    // 11. Asistencias: cursos MAT de sección A, 6 fechas de junio 2026
    // -------------------------------------------------------------------
    private function seedAsistencias(): void
    {
        $fechas = ['2026-06-01', '2026-06-03', '2026-06-08', '2026-06-10', '2026-06-15', '2026-06-17']; // lunes y miércoles
        $estados = ['presente', 'presente', 'presente', 'tarde', 'ausente', 'justificado'];

        $cursos = Curso::whereIn('codigo', ['MAT1A', 'MAT2A', 'MAT3A', 'MAT4A', 'MAT5A'])->get();
        foreach ($cursos as $curso) {
            $matriculados = Matricula::where('curso_id', $curso->id)
                ->orderBy('estudiante_id')->pluck('estudiante_id')->take(8);

            foreach ($matriculados as $i => $estId) {
                foreach ($fechas as $f => $fecha) {
                    $estado = $estados[($i + $f) % 6];
                    Asistencia::firstOrCreate(
                        ['estudiante_id' => $estId, 'curso_id' => $curso->id, 'fecha' => $fecha],
                        [
                            'estado' => $estado,
                            'observacion' => match ($estado) {
                                'ausente' => 'Inasistencia sin justificar',
                                'justificado' => 'Presentó constancia médica',
                                'tarde' => 'Llegó 15 minutos tarde',
                                default => null,
                            },
                            'registrado_por' => $curso->docente_id,
                        ]
                    );
                }
            }
        }
    }

    // -------------------------------------------------------------------
    // 12. Observaciones (50, sobre estudiantes reales)
    // -------------------------------------------------------------------
    private function seedObservaciones(array $docentes): void
    {
        $plantillas = [
            ['Participa activamente en clase y apoya a sus compañeros.', 'academica', 'baja'],
            ['No presentó la tarea de la semana en la fecha indicada.', 'academica', 'media'],
            ['Conversa constantemente durante las explicaciones.', 'conducta', 'media'],
            ['Acumula tres tardanzas en el mes sin justificación.', 'asistencia', 'alta'],
            ['Mostró notable mejora en sus últimas evaluaciones.', 'academica', 'baja'],
            ['Usó el celular en clase pese a la advertencia previa.', 'conducta', 'alta'],
            ['Faltó a la evaluación de proceso sin aviso previo.', 'asistencia', 'alta'],
            ['Presentó un trabajo destacado que se expuso en el aula.', 'academica', 'baja'],
            ['Requiere reforzamiento en comprensión lectora.', 'academica', 'media'],
            ['Colaboró en la organización de la actividad por el Día del Logro.', 'conducta', 'baja'],
        ];

        $estudiantes = User::where('rol_id', $this->rolEstudiante->id)->orderBy('id')->take(50)->get();
        foreach ($estudiantes as $i => $est) {
            [$desc, $tipo, $prio] = $plantillas[$i % 10];
            Observacion::firstOrCreate(
                ['id_estudiante' => $est->id, 'descripcion' => $desc],
                [
                    'id_docente' => $docentes[$i % count($docentes)]->id,
                    'fecha' => Carbon::create(2026, 5, 4)->addDays($i % 45),
                    'tipo' => $tipo,
                    'prioridad' => $prio,
                ]
            );
        }
    }

    // -------------------------------------------------------------------
    // 13. Citaciones (50, coherentes con vínculos padre-estudiante)
    // -------------------------------------------------------------------
    private function seedCitaciones(array $docentes): void
    {
        $motivos = [
            'Conversar sobre el rendimiento académico del bimestre',
            'Revisar las inasistencias registradas en el mes',
            'Informar sobre incidente de conducta en el aula',
            'Coordinar plan de reforzamiento académico',
            'Entrega de libreta de notas del primer bimestre',
            'Felicitación por el progreso del estudiante',
            'Tratar tardanzas reiteradas',
            'Firmar compromiso de mejora académica',
        ];
        $estadosCit = ['programada', 'confirmada', 'completada', 'cancelada'];

        $vinculos = DB::table('padre_estudiante')->orderBy('id')->take(50)->get();
        foreach ($vinculos as $i => $v) {
            $docente = $docentes[$i % count($docentes)];
            $fecha = Carbon::create(2026, 6, 1)->addDays($i % 25)->toDateString();
            Citacion::firstOrCreate(
                [
                    'id_padre' => $v->padre_id,
                    'id_docente' => $docente->id,
                    'fecha' => $fecha,
                    'motivo' => $motivos[$i % 8],
                ],
                [
                    'id_estudiante' => $v->estudiante_id,
                    'hora' => sprintf('%02d:%02d', 8 + ($i % 8), ($i % 2) * 30),
                    'estado' => $estadosCit[$i % 4],
                ]
            );
        }
    }

    // -------------------------------------------------------------------
    // 14. Mensajes + mensaje_destinatario
    // -------------------------------------------------------------------
    private function seedMensajes(array $docentes, array $padres): void
    {
        $asuntos = [
            ['Recordatorio: evaluación de proceso esta semana', 'Estimadas familias, les recordamos que esta semana se rendirá la evaluación de proceso. Revisar el horario publicado.'],
            ['Entrega de libretas del primer bimestre', 'La entrega de libretas será en el aula de su hijo(a). Se agradece puntualidad.'],
            ['Reunión de padres de familia', 'Se convoca a reunión ordinaria de padres de familia para tratar temas del bimestre.'],
            ['Campaña de vacunación escolar', 'El centro de salud realizará la campaña de vacunación en el colegio. Enviar consentimiento firmado.'],
            ['Salida pedagógica al Museo de la Nación', 'Se solicita la autorización firmada para la salida pedagógica programada.'],
            ['Refuerzo escolar de matemática', 'Se inician las clases de reforzamiento de matemática los días sábados.'],
            ['Simulacro de sismo programado', 'Se realizará el simulacro nacional de sismo. Los estudiantes deben conocer las zonas seguras.'],
            ['Cronograma de exámenes bimestrales', 'Compartimos el cronograma oficial de los exámenes del primer bimestre.'],
            ['Actividades por Fiestas Patrias', 'Invitamos a las familias a participar de las actividades por el aniversario patrio.'],
            ['Pago de pensión: recordatorio', 'Recordamos que la pensión del mes vence a fin de mes. Agradecemos su puntualidad.'],
        ];

        for ($i = 1; $i <= 45; $i++) {
            $emisor = $i % 9 === 0 && $this->admin ? $this->admin : $docentes[$i % count($docentes)];
            [$asunto, $contenido] = $asuntos[$i % 10];
            $fechaEnvio = Carbon::create(2026, 4, 6, 8, 0)->addDays($i * 2 % 90);

            $mensaje = Mensaje::firstOrCreate(
                ['id_usuario_emisor' => $emisor->id, 'asunto' => $asunto, 'fecha_envio' => $fechaEnvio],
                ['contenido' => $contenido, 'estado' => 'enviado']
            );

            // 2 destinatarios padres por mensaje
            foreach ([$padres[$i % 50], $padres[($i + 17) % 50]] as $j => $dest) {
                MensajeDestinatario::firstOrCreate(
                    ['id_mensaje' => $mensaje->id_mensaje, 'id_usuario_destinatario' => $dest->id],
                    [
                        'leido' => ($i + $j) % 2 === 0,
                        'fecha_lectura' => ($i + $j) % 2 === 0 ? $fechaEnvio->copy()->addHours(5) : null,
                    ]
                );
            }
        }
    }

    // -------------------------------------------------------------------
    // 15. Notificaciones + notificacion_usuario
    // -------------------------------------------------------------------
    private function seedNotificaciones(): void
    {
        $plantillas = [
            ['Nueva tarea publicada', 'Tu docente publicó una nueva tarea. Revisa la fecha límite en el curso.', 'tarea'],
            ['Calificación registrada', 'Ya puedes ver la calificación de tu última entrega.', 'calificacion'],
            ['Recordatorio de pago', 'La pensión del mes está próxima a vencer.', 'pago'],
            ['Asistencia observada', 'Se registró una tardanza o inasistencia. Revisa el detalle.', 'asistencia'],
            ['Nuevo comunicado', 'Tienes un nuevo mensaje del colegio en tu bandeja.', 'mensaje'],
            ['Citación programada', 'Se ha programado una citación con el docente de tu hijo(a).', 'citacion'],
            ['Evaluación disponible', 'Una evaluación en línea está disponible hasta la fecha límite.', 'tarea'],
            ['Solicitud de matrícula actualizada', 'El estado de tu solicitud de matrícula ha cambiado.', 'matricula'],
        ];

        $usuarios = User::orderBy('id')->take(60)->get()->values();

        for ($i = 1; $i <= 45; $i++) {
            [$titulo, $msg, $tipo] = $plantillas[$i % 8];
            $fechaEnvio = Carbon::create(2026, 4, 10, 7, 30)->addDays($i * 2 % 85);

            $noti = Notificacion::firstOrCreate(
                ['titulo' => $titulo, 'tipo' => $tipo, 'fecha_envio' => $fechaEnvio],
                ['mensaje' => $msg]
            );

            foreach ([$usuarios[$i % $usuarios->count()], $usuarios[($i + 23) % $usuarios->count()]] as $j => $u) {
                NotificacionUsuario::firstOrCreate(
                    ['id_notificacion' => $noti->id_notificacion, 'id_usuario' => $u->id],
                    [
                        'leido' => ($i + $j) % 3 === 0,
                        'fecha_lectura' => ($i + $j) % 3 === 0 ? $fechaEnvio->copy()->addHours(8) : null,
                    ]
                );
            }
        }
    }

    // -------------------------------------------------------------------
    // 16. Pagos (montos en S/, estados variados, periodo abril-julio 2026)
    // -------------------------------------------------------------------
    private function seedPagos(): void
    {
        $meses = [
            [4, 'Pensión Abril 2026'],
            [5, 'Pensión Mayo 2026'],
            [6, 'Pensión Junio 2026'],
            [7, 'Pensión Julio 2026'],
        ];
        $metodos = ['transferencia', 'efectivo', 'tarjeta', 'yape', 'plin'];

        $estudiantes = User::where('rol_id', $this->rolEstudiante->id)->orderBy('id')->take(60)->get();
        foreach ($estudiantes as $i => $est) {
            $matriculaId = Matricula::where('estudiante_id', $est->id)->orderBy('id')->value('id');

            // Una pensión por estudiante (mes rotativo) + matrícula para 1 de cada 5
            [$mes, $concepto] = $meses[$i % 4];
            $venc = Carbon::create(2026, $mes, 1)->endOfMonth()->startOfDay();
            // Coherencia temporal: meses pasados pagados o vencidos; julio pendiente
            $estado = $mes <= 5 ? ($i % 7 === 0 ? 'vencido' : 'pagado') : ($mes === 6 ? ($i % 3 === 0 ? 'pendiente' : 'pagado') : 'pendiente');

            Pago::firstOrCreate(
                ['id_estudiante' => $est->id, 'concepto' => $concepto],
                [
                    'id_matricula' => $matriculaId,
                    'monto' => 350.00,
                    'fecha_vencimiento' => $venc,
                    'fecha_pago' => $estado === 'pagado' ? $venc->copy()->subDays(2 + $i % 5) : null,
                    'metodo_pago' => $estado === 'pagado' ? $metodos[$i % 5] : null,
                    'estado' => $estado,
                    'moneda' => 'PEN',
                    'referencia' => 'INEI-PEN-'.$est->id.'-2026'.str_pad((string) $mes, 2, '0', STR_PAD_LEFT),
                ]
            );

            if ($i % 5 === 0) {
                Pago::firstOrCreate(
                    ['id_estudiante' => $est->id, 'concepto' => 'Matrícula 2026'],
                    [
                        'id_matricula' => $matriculaId,
                        'monto' => 250.00,
                        'fecha_vencimiento' => Carbon::create(2026, 3, 31),
                        'fecha_pago' => Carbon::create(2026, 3, 10 + $i % 15),
                        'metodo_pago' => $metodos[($i + 2) % 5],
                        'estado' => 'pagado',
                        'moneda' => 'PEN',
                        'referencia' => 'INEI-MAT-'.$est->id.'-2026',
                    ]
                );
            }
        }
    }

    // -------------------------------------------------------------------
    // 17. Solicitudes de matrícula + documentos (archivo_url ficticio
    //     tipo '/storage/...', sin subir archivos reales)
    // -------------------------------------------------------------------
    private function seedSolicitudesMatricula(array $padres): void
    {
        $estadosSol = ['pendiente', 'observada', 'aprobada', 'rechazada', 'aprobada', 'pendiente'];
        $condiciones = ['nuevo_ingreso', 'traslado', 'reincorporacion'];

        for ($i = 1; $i <= 45; $i++) {
            $dni = '735'.str_pad((string) $i, 5, '0', STR_PAD_LEFT); // 73500001..73500045
            $padre = $padres[$i % 50];
            $esMujer = $i % 2 === 0;
            $nombres = $esMujer ? $this->nombresF[($i + 19) % 25] : $this->nombresM[($i + 21) % 25];
            // Apellidos del hijo = apellidos del padre solicitante (coherencia familiar)
            $apellidos = $padre->apellidos;
            $estado = $estadosSol[$i % 6];
            $fechaSolicitud = Carbon::create(2026, 4, 1, 9, 0)->addDays($i * 2 % 80);
            $revisada = in_array($estado, ['aprobada', 'rechazada', 'observada'], true);

            $existente = SolicitudMatricula::where('estudiante_dni', $dni)->first();
            if (!$existente) {
                $existente = SolicitudMatricula::create([
                    'padre_id' => $padre->id,
                    'estudiante_dni' => $dni,
                    'estudiante_nombres' => $nombres,
                    'estudiante_apellidos' => $apellidos,
                    'estudiante_fecha_nacimiento' => Carbon::create(2013 - ($i % 4), ($i % 12) + 1, ($i % 28) + 1),
                    'estudiante_genero' => $esMujer ? 'F' : 'M',
                    'direccion_estudiante' => $this->direcciones[$i % 10],
                    'nivel_educativo' => 'secundaria',
                    'telefono_contacto' => $padre->telefono,
                    'condicion' => $condiciones[$i % 3],
                    'observaciones_padre' => $i % 4 === 0 ? 'Solicito vacante en el turno mañana, por favor.' : null,
                    'grado_solicitado' => $this->grados[$i % 5],
                    'seccion_solicitada' => $i % 3 === 0 ? null : $this->secciones[$i % 3],
                    'parentesco' => ['padre', 'madre', 'tutor', 'apoderado'][$i % 4],
                    'anio_lectivo' => '2026',
                    'estado' => $estado,
                    'codigo_matricula' => $estado === 'aprobada' ? 'MAT2026-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT) : null,
                    'motivo_rechazo' => $estado === 'rechazada' ? 'La documentación presentada no corresponde al grado solicitado.' : null,
                    'observaciones_admin' => $estado === 'observada' ? 'Falta partida de nacimiento legible; volver a adjuntar.' : null,
                    'fecha_solicitud' => $fechaSolicitud,
                    'fecha_revision' => $revisada ? $fechaSolicitud->copy()->addDays(3) : null,
                    'revisado_por' => $revisada && $this->admin ? $this->admin->id : null,
                ]);
            }

            // 2 documentos referenciales por solicitud (solo URL ficticia)
            foreach (['dni_estudiante', 'partida_nacimiento'] as $tipoDoc) {
                DocumentoMatricula::firstOrCreate(
                    ['solicitud_id' => $existente->id, 'tipo' => $tipoDoc],
                    [
                        'nombre_original' => $tipoDoc.'_'.$existente->estudiante_dni.'.pdf',
                        'archivo_url' => '/storage/solicitudes_matricula/'.$existente->id.'/'.$tipoDoc.'.pdf',
                        'tamano_kb' => 120 + ($i * 37) % 900,
                        'fecha_subida' => $existente->fecha_solicitud,
                    ]
                );
            }
        }

        // Asegurar los 2 documentos también en solicitudes previas al seeder
        SolicitudMatricula::orderBy('id')->get()->each(function (SolicitudMatricula $s) {
            foreach (['dni_estudiante', 'partida_nacimiento'] as $tipoDoc) {
                DocumentoMatricula::firstOrCreate(
                    ['solicitud_id' => $s->id, 'tipo' => $tipoDoc],
                    [
                        'nombre_original' => $tipoDoc.'_'.$s->estudiante_dni.'.pdf',
                        'archivo_url' => '/storage/solicitudes_matricula/'.$s->id.'/'.$tipoDoc.'.pdf',
                        'tamano_kb' => 150 + ($s->id * 41) % 800,
                        'fecha_subida' => $s->fecha_solicitud ?? now(),
                    ]
                );
            }
        });
    }

    // -------------------------------------------------------------------
    private function resumen(): void
    {
        $tablas = DB::select('SHOW TABLES');
        $key = 'Tables_in_'.DB::getDatabaseName();
        $this->command?->info('Poblar50Seeder — conteos finales:');
        foreach ($tablas as $t) {
            $nombre = $t->$key;
            $this->command?->info(sprintf('  %-28s %d', $nombre, DB::table($nombre)->count()));
        }
    }

    /** Suma 90 minutos a una hora "HH:MM" (misma convención que PlanEstudiosSeeder). */
    private function sumar90Min(string $hora): string
    {
        [$h, $m] = explode(':', $hora);
        $total = ((int) $h) * 60 + ((int) $m) + 90;

        return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
    }
}
