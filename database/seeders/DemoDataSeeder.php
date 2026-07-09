<?php

namespace Database\Seeders;

use App\Models\AsignacionDocente;
use App\Models\Asistencia;
use App\Models\Calificacion;
use App\Models\Citacion;
use App\Models\Contenido;
use App\Models\Curso;
use App\Models\EntregaTarea;
use App\Models\Horario;
use App\Models\Matricula;
use App\Models\Mensaje;
use App\Models\MensajeDestinatario;
use App\Models\Notificacion;
use App\Models\NotificacionUsuario;
use App\Models\Observacion;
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
 * Llena todas las tablas con un mínimo de 5 registros para una demo completa.
 * Es idempotente: usa firstOrCreate / updateOrCreate / insertOrIgnore donde
 * tenga sentido para que se pueda re-ejecutar sin duplicar datos.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $docenteRol = Rol::where('nombre', 'docente')->first();
        $estudRol = Rol::where('nombre', 'estudiante')->first();
        $padreRol = Rol::where('nombre', 'padre')->first();

        // 1. Estudiantes (asegurar al menos 8) ---------------------------------
        $estudData = [
            ['72100001', 'Camila',    'Rivera Solís',    '3ro', 'A'],
            ['72100002', 'Mateo',     'Vargas Quispe',   '3ro', 'B'],
            ['72100003', 'Valentina', 'Cárdenas Pinto',  '4to', 'A'],
            ['72100004', 'Sebastián', 'Flores Tello',    '4to', 'B'],
            ['72100005', 'Isabella',  'Morales Ríos',    '5to', 'A'],
        ];
        foreach ($estudData as [$dni, $nom, $ape, $grado, $sec]) {
            User::firstOrCreate(
                ['dni' => $dni],
                [
                    'nombres' => $nom, 'apellidos' => $ape,
                    'email' => Str::lower(Str::slug("$nom.$ape", '.')).'@inei46.edu.pe',
                    'password' => 'estud1234', 'rol_id' => $estudRol->id,
                    'grado' => $grado, 'seccion' => $sec, 'estado' => true,
                ]
            );
        }

        // 2. Padres adicionales (5) -------------------------------------------
        $padresData = [
            ['32100001', 'Roberto',  'Rivera Castro',  'roberto.rivera@gmail.com',  '987100001'],
            ['32100002', 'Patricia', 'Solís Aguilar',  'patricia.solis@gmail.com',  '987100002'],
            ['32100003', 'Fernando', 'Vargas Lima',    'fernando.vargas@gmail.com', '987100003'],
            ['32100004', 'Mónica',   'Pinto Salazar',  'monica.pinto@gmail.com',    '987100004'],
            ['32100005', 'Hugo',     'Flores Romero',  'hugo.flores@gmail.com',     '987100005'],
        ];
        foreach ($padresData as [$dni, $nom, $ape, $email, $tel]) {
            User::firstOrCreate(
                ['dni' => $dni],
                [
                    'nombres' => $nom, 'apellidos' => $ape, 'email' => $email,
                    'password' => 'padre1234', 'rol_id' => $padreRol->id,
                    'telefono' => $tel, 'estado' => true,
                ]
            );
        }

        // 3. Docente extra (1 nuevo) ------------------------------------------
        User::firstOrCreate(
            ['dni' => '45667788'],
            [
                'nombres' => 'Pedro', 'apellidos' => 'Cabrera Núñez',
                'email' => 'pedro.cabrera@inei46.edu.pe', 'password' => 'docente1234',
                'rol_id' => $docenteRol->id, 'estado' => true,
            ]
        );

        // Lookups -------------------------------------------------------------
        $maria     = User::where('dni', '71283945')->first();
        $diego     = User::where('dni', '71382846')->first();
        $andre     = User::where('dni', '71493847')->first();
        $camila    = User::where('dni', '72100001')->first();
        $mateo     = User::where('dni', '72100002')->first();
        $valentina = User::where('dni', '72100003')->first();
        $sebastian = User::where('dni', '72100004')->first();
        $isabella  = User::where('dni', '72100005')->first();

        $carlos = User::where('dni', '40556677')->first();
        $lucia  = User::where('dni', '41223344')->first();
        $juan   = User::where('dni', '42334455')->first();
        $ana    = User::where('dni', '43445566')->first();
        $sofia  = User::where('dni', '44556677')->first();
        $pedro  = User::where('dni', '45667788')->first();
        $admin  = User::where('dni', '70112233')->first();

        $julian   = User::where('dni', '32445566')->first();
        $roberto  = User::where('dni', '32100001')->first();
        $patricia = User::where('dni', '32100002')->first();
        $fernando = User::where('dni', '32100003')->first();
        $monica   = User::where('dni', '32100004')->first();
        $hugo     = User::where('dni', '32100005')->first();

        $estudiantes = collect([$maria, $diego, $andre, $camila, $mateo, $valentina, $sebastian, $isabella])
            ->filter()->values();

        // 4. Vínculos padre-estudiante (5+ nuevos) ----------------------------
        $vinculos = [
            [$roberto->id,  $camila->id,    'padre'],
            [$patricia->id, $camila->id,    'madre'],
            [$fernando->id, $mateo->id,     'padre'],
            [$monica->id,   $valentina->id, 'madre'],
            [$hugo->id,     $sebastian->id, 'tutor'],
            [$julian->id,   $diego->id,     'apoderado'],
        ];
        foreach ($vinculos as [$pid, $eid, $par]) {
            DB::table('padre_estudiante')->updateOrInsert(
                ['padre_id' => $pid, 'estudiante_id' => $eid],
                ['parentesco' => $par, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // 5. Cursos -- asegurar que existan los del seeder principal ----------
        $cursos = Curso::all()->keyBy('codigo');

        // 6. Matrículas (mínimo 5+ nuevas) ------------------------------------
        $matriculas = [
            [$diego->id,     'CUR001'], [$diego->id,     'CUR002'],
            [$andre->id,     'CUR001'], [$andre->id,     'CUR002'],
            [$camila->id,    'CUR001'], [$camila->id,    'CUR002'],
            [$mateo->id,     'CUR001'],
            [$valentina->id, 'CUR003'],
            [$sebastian->id, 'CUR003'],
            [$isabella->id,  'CUR004'],
        ];
        foreach ($matriculas as [$est, $cod]) {
            $curso = $cursos[$cod] ?? null;
            if (!$curso) continue;
            Matricula::firstOrCreate(
                ['estudiante_id' => $est, 'curso_id' => $curso->id],
                ['fecha_matricula' => Carbon::create(2026, 5, 1), 'estado' => 'activa']
            );
        }

        // 7. Asignaciones docente + Horarios (5+) -----------------------------
        $asignaciones = [
            ['CUR001', $carlos->id, 'Aula 301', ['lunes' => '08:00-09:30', 'miercoles' => '08:00-09:30']],
            ['CUR002', $lucia->id,  'Aula 301', ['martes' => '09:45-11:15', 'jueves' => '09:45-11:15']],
            ['CUR003', $juan->id,   'Lab. Ciencias', ['lunes' => '10:00-11:30']],
            ['CUR004', $ana->id,    'Aula 501', ['miercoles' => '13:00-14:30']],
            ['CUR005', $sofia->id,  'Aula 101', ['viernes' => '08:00-09:30']],
        ];
        foreach ($asignaciones as [$cod, $docId, $aula, $franjas]) {
            $curso = $cursos[$cod] ?? null;
            if (!$curso) continue;
            $asig = AsignacionDocente::firstOrCreate(
                ['id_docente' => $docId, 'id_curso' => $curso->id, 'periodo' => '2026-I'],
                ['aula' => $aula, 'fecha_asignacion' => Carbon::create(2026, 3, 1), 'estado' => 'activa']
            );
            foreach ($franjas as $dia => $rango) {
                [$ini, $fin] = explode('-', $rango);
                Horario::firstOrCreate(
                    ['id_asignacion' => $asig->id_asignacion, 'dia_semana' => $dia, 'hora_inicio' => $ini.':00'],
                    ['hora_fin' => $fin.':00', 'aula' => $aula]
                );
            }
        }

        // 8. Tareas (5+) ------------------------------------------------------
        $tareasData = [
            ['CUR001', 'tarea',      'Práctica calificada 03 · Ecuaciones lineales', 'Resolver 1-15 del capítulo 4.',  Carbon::create(2026, 5, 20, 23, 59), 20, true],
            ['CUR001', 'evaluacion', 'Evaluación parcial · Álgebra',                 'Examen sobre operaciones algebraicas.', Carbon::create(2026, 5, 25, 23, 59), 20, true],
            ['CUR002', 'tarea',      'Análisis literario · Cuento corto',            'Análisis de "El sueño del pongo".', Carbon::create(2026, 5, 18, 23, 59), 20, true],
            ['CUR003', 'tarea',      'Informe de laboratorio · Fotosíntesis',        'Reporte completo del experimento.', Carbon::create(2026, 5, 22, 23, 59), 20, true],
            ['CUR004', 'examen',     'Examen bimestral · República Aristocrática',   'Examen oficial del bimestre.',      Carbon::create(2026, 5, 28, 23, 59), 20, true],
        ];
        foreach ($tareasData as [$cod, $tipo, $tit, $desc, $limite, $pmax, $pub]) {
            $curso = $cursos[$cod] ?? null;
            if (!$curso) continue;
            Tarea::firstOrCreate(
                ['curso_id' => $curso->id, 'titulo' => $tit],
                ['tipo' => $tipo, 'descripcion' => $desc, 'fecha_limite' => $limite, 'puntaje_maximo' => $pmax, 'publicada' => $pub]
            );
        }

        // 9. Preguntas para la evaluación parcial de Álgebra ------------------
        $evalAlgebra = Tarea::where('titulo', 'Evaluación parcial · Álgebra')->first();
        if ($evalAlgebra) {
            $preguntas = [
                [1, '¿Cuál es la solución de 2x + 6 = 14?',          'opcion_multiple', ['x = 2', 'x = 3', 'x = 4', 'x = 5'], 'x = 4',  4],
                [2, 'Resuelve: (3x - 5) - (x + 2) = ?',              'opcion_multiple', ['2x - 3', '2x - 7', '4x - 7', '2x + 3'], '2x - 7', 4],
                [3, 'Factoriza: x² - 9',                              'respuesta_corta', null, '(x-3)(x+3)', 4],
                [4, '¿Qué es una ecuación lineal?',                   'desarrollo',      null, null, 4],
                [5, 'Si 5x = 25, ¿cuánto vale x?',                    'opcion_multiple', ['3', '4', '5', '6'], '5',         4],
            ];
            foreach ($preguntas as [$num, $enun, $tipo, $opc, $resp, $punt]) {
                Pregunta::firstOrCreate(
                    ['tarea_id' => $evalAlgebra->id, 'numero' => $num],
                    [
                        'enunciado' => $enun, 'tipo' => $tipo,
                        'opciones' => $opc ? json_encode($opc, JSON_UNESCAPED_UNICODE) : null,
                        'respuesta_correcta' => $resp, 'puntaje' => $punt,
                    ]
                );
            }
        }

        // 10. Entregas de tarea (5+) + 11. Calificaciones (5+) -----------------
        $tareaEcuaciones = Tarea::where('titulo', 'Práctica calificada 03 · Ecuaciones lineales')->first();
        $tareaLiterario  = Tarea::where('titulo', 'Análisis literario · Cuento corto')->first();
        $infoLab         = Tarea::where('titulo', 'Informe de laboratorio · Fotosíntesis')->first();

        $entregasPlan = [
            [$tareaEcuaciones, $diego,     'Adjunto los 15 ejercicios resueltos.', Carbon::create(2026, 5, 18, 19, 0), 18, $carlos],
            [$tareaEcuaciones, $andre,     'Resolución completa con procedimiento.', Carbon::create(2026, 5, 19, 21, 0), 16, $carlos],
            [$tareaEcuaciones, $camila,    'Entrega de Camila — solo logré los 10 primeros.', Carbon::create(2026, 5, 19, 22, 0), 14, $carlos],
            [$tareaLiterario,  $maria,     'Análisis completo, 5 páginas.', Carbon::create(2026, 5, 17, 18, 30), 19, $lucia],
            [$tareaLiterario,  $diego,     'Análisis enfocado en el personaje.', Carbon::create(2026, 5, 17, 20, 0), 17, $lucia],
            [$infoLab,         $valentina, 'Reporte con tablas y conclusiones.', Carbon::create(2026, 5, 21, 17, 0), 20, $juan],
        ];
        foreach ($entregasPlan as [$tarea, $est, $contenido, $fecha, $nota, $docente]) {
            if (!$tarea || !$est) continue;
            $entrega = EntregaTarea::firstOrCreate(
                ['tarea_id' => $tarea->id, 'estudiante_id' => $est->id],
                ['contenido' => $contenido, 'fecha_entrega' => $fecha, 'estado' => 'entregada']
            );
            Calificacion::firstOrCreate(
                ['entrega_id' => $entrega->id],
                ['puntaje' => $nota, 'observacion' => 'Buen trabajo.', 'docente_id' => $docente->id, 'fecha_registro' => $fecha->copy()->addDays(2)]
            );
        }

        // 12. Asistencias (5+ días para el curso de Matemáticas) ---------------
        $cursoMate = $cursos['CUR001'] ?? null;
        if ($cursoMate) {
            $estudiantesMate = [$maria, $diego, $andre, $camila, $mateo];
            $fechas = [
                Carbon::create(2026, 5, 5), Carbon::create(2026, 5, 7),
                Carbon::create(2026, 5, 8), Carbon::create(2026, 5, 12),
                Carbon::create(2026, 5, 14),
            ];
            $estados = ['presente', 'presente', 'tarde', 'presente', 'ausente'];
            foreach ($fechas as $idx => $fecha) {
                foreach ($estudiantesMate as $i => $est) {
                    if (!$est) continue;
                    $estado = $estados[($idx + $i) % count($estados)];
                    Asistencia::firstOrCreate(
                        ['estudiante_id' => $est->id, 'curso_id' => $cursoMate->id, 'fecha' => $fecha->toDateString()],
                        [
                            'estado' => $estado,
                            'observacion' => $estado === 'ausente' ? 'Falta sin justificar' : null,
                            'registrado_por' => $carlos->id,
                        ]
                    );
                }
            }
        }

        // 13. Unidades + 14. Contenidos (5+) -----------------------------------
        $unidadesPlan = [
            ['CUR001', 1, 'Operaciones algebraicas',  'Suma, resta, multiplicación y división con variables.'],
            ['CUR001', 2, 'Ecuaciones lineales',      'Resolución de ecuaciones de primer grado.'],
            ['CUR002', 1, 'Comprensión lectora',      'Estrategias de lectura crítica.'],
            ['CUR003', 1, 'La célula',                'Estructura y función celular.'],
            ['CUR004', 1, 'República Aristocrática',  '1895-1919.'],
        ];
        foreach ($unidadesPlan as [$cod, $num, $tit, $desc]) {
            $curso = $cursos[$cod] ?? null;
            if (!$curso) continue;
            $u = Unidad::firstOrCreate(
                ['curso_id' => $curso->id, 'numero' => $num],
                ['titulo' => $tit, 'descripcion' => $desc]
            );

            $contenidosPlan = [
                ["{$num}.1 Introducción a $tit", 'texto',         'Lectura introductoria.', null, 1],
                ["{$num}.2 Video explicativo",   'video',         'Video de 15 min.',       'https://example.com/video', 1],
                ["{$num}.3 Presentación PPT",    'presentacion',  'Slides del tema.',       'https://example.com/ppt',   1],
            ];
            foreach ($contenidosPlan as [$ctit, $tipo, $cdesc, $url, $rec]) {
                Contenido::firstOrCreate(
                    ['unidad_id' => $u->id, 'titulo' => $ctit],
                    ['tipo' => $tipo, 'descripcion' => $cdesc, 'url' => $url, 'recursos' => $rec, 'subido_por' => $carlos->id]
                );
            }
        }

        // 15. Observaciones (5+) ----------------------------------------------
        $obsPlan = [
            [$maria->id,     $carlos->id, 'Excelente participación en clase.',           'academica', 'baja'],
            [$diego->id,     $carlos->id, 'No entregó tarea a tiempo.',                  'academica', 'media'],
            [$andre->id,     $lucia->id,  'Conversa durante la lectura.',                'conducta',  'media'],
            [$camila->id,    $juan->id,   '3 inasistencias seguidas sin justificar.',    'asistencia','alta'],
            [$mateo->id,     $ana->id,    'Mejoró su promedio considerablemente.',       'academica', 'baja'],
            [$sebastian->id, $sofia->id,  'Faltó al examen sin previo aviso.',           'asistencia','alta'],
        ];
        foreach ($obsPlan as [$estId, $docId, $desc, $tipo, $prio]) {
            Observacion::firstOrCreate(
                ['id_estudiante' => $estId, 'descripcion' => $desc],
                ['id_docente' => $docId, 'fecha' => Carbon::create(2026, 5, rand(5, 12)), 'tipo' => $tipo, 'prioridad' => $prio]
            );
        }

        // 16. Citaciones (5+) -------------------------------------------------
        $citacionesPlan = [
            [$roberto->id,  $carlos->id, $camila->id,    'Conversar sobre rendimiento académico', '2026-05-20', '10:00'],
            [$patricia->id, $juan->id,   $camila->id,    'Revisar inasistencias del mes',        '2026-05-22', '14:00'],
            [$fernando->id, $ana->id,    $mateo->id,     'Felicitación por mejora académica',    '2026-05-23', '11:00'],
            [$julian->id,   $lucia->id,  $maria->id,     'Reunión semestral con tutor',           '2026-05-25', '15:30'],
            [$hugo->id,     $sofia->id,  $sebastian->id, 'Tratar incidente del examen',          '2026-05-26', '09:00'],
        ];
        foreach ($citacionesPlan as [$pid, $did, $eid, $motivo, $fecha, $hora]) {
            Citacion::firstOrCreate(
                ['id_padre' => $pid, 'id_docente' => $did, 'fecha' => $fecha, 'motivo' => $motivo],
                ['id_estudiante' => $eid, 'hora' => $hora, 'estado' => 'pendiente']
            );
        }

        // 17. Mensajes + destinatarios (5+) -----------------------------------
        $mensajesPlan = [
            [$carlos->id, 'Recordatorio · Examen parcial el viernes', 'Estimados padres, les recordamos el examen parcial de Matemáticas este viernes.', [$julian->id, $roberto->id, $fernando->id]],
            [$lucia->id,  'Lectura asignada para la próxima semana',   'Por favor revisar el libro asignado.', [$julian->id, $roberto->id]],
            [$admin->id,  'Asamblea de padres · Sábado 25',            'Convocatoria oficial a la asamblea general.', [$julian->id, $roberto->id, $patricia->id, $fernando->id, $monica->id, $hugo->id]],
            [$ana->id,    'Resultados del examen bimestral',           'Los resultados están publicados en el sistema.', [$fernando->id]],
            [$juan->id,   'Salida pedagógica al museo',                'Se solicita autorización firmada.', [$roberto->id, $patricia->id, $monica->id]],
        ];
        foreach ($mensajesPlan as $idx => [$emisorId, $asunto, $contenido, $destinatarios]) {
            $m = Mensaje::firstOrCreate(
                ['id_usuario_emisor' => $emisorId, 'asunto' => $asunto],
                ['contenido' => $contenido, 'fecha_envio' => Carbon::create(2026, 5, 5 + $idx, 8, 0), 'estado' => 'enviado']
            );
            foreach ($destinatarios as $dId) {
                MensajeDestinatario::firstOrCreate(
                    ['id_mensaje' => $m->id_mensaje, 'id_usuario_destinatario' => $dId],
                    ['leido' => false]
                );
            }
        }

        // 18. Notificaciones + asignación a usuarios (5+) ----------------------
        $notificacionesPlan = [
            ['Nueva tarea publicada',          'Práctica calificada 03 disponible para entregar.', 'tarea',         [$maria->id, $diego->id, $andre->id, $camila->id, $mateo->id]],
            ['Calificación registrada',         'Tu entrega ha sido calificada con 18/20.',          'calificacion',  [$diego->id]],
            ['Recordatorio de pago',            'Tu pensión vence en 3 días.',                       'pago',          [$julian->id, $roberto->id, $fernando->id]],
            ['Asistencia registrada',           'Hoy se registró tu asistencia del día.',            'asistencia',    [$maria->id, $diego->id]],
            ['Nuevo comunicado del colegio',    'Tienes un nuevo mensaje en tu bandeja.',            'mensaje',       [$julian->id, $roberto->id, $patricia->id]],
        ];
        foreach ($notificacionesPlan as [$titulo, $msg, $tipo, $usuarios]) {
            $n = Notificacion::firstOrCreate(
                ['titulo' => $titulo, 'tipo' => $tipo],
                ['mensaje' => $msg, 'fecha_envio' => now()]
            );
            foreach ($usuarios as $uid) {
                NotificacionUsuario::firstOrCreate(
                    ['id_notificacion' => $n->id_notificacion, 'id_usuario' => $uid],
                    ['leido' => false]
                );
            }
        }

        // 19. Pagos (5+ por algunos estudiantes) ------------------------------
        $pagosPlan = [
            [$maria->id,     'Pensión Abril',     350.00, 'pagado',    Carbon::create(2026, 4, 30), Carbon::create(2026, 4, 28), 'transferencia'],
            [$maria->id,     'Pensión Mayo',      350.00, 'pendiente', Carbon::create(2026, 5, 30), null,                        null],
            [$diego->id,     'Pensión Abril',     350.00, 'pagado',    Carbon::create(2026, 4, 30), Carbon::create(2026, 4, 29), 'transferencia'],
            [$diego->id,     'Pensión Mayo',      350.00, 'pendiente', Carbon::create(2026, 5, 30), null,                        null],
            [$andre->id,     'Pensión Mayo',      350.00, 'vencido',   Carbon::create(2026, 5, 10), null,                        null],
            [$camila->id,    'Matrícula 2026',    250.00, 'pagado',    Carbon::create(2026, 3, 15), Carbon::create(2026, 3, 10), 'efectivo'],
            [$camila->id,    'Pensión Mayo',      350.00, 'pendiente', Carbon::create(2026, 5, 30), null,                        null],
            [$mateo->id,     'Pensión Mayo',      350.00, 'pendiente', Carbon::create(2026, 5, 30), null,                        null],
            [$valentina->id, 'Pensión Mayo',      350.00, 'pendiente', Carbon::create(2026, 5, 30), null,                        null],
            [$sebastian->id, 'Cuota deportes',     80.00, 'pagado',    Carbon::create(2026, 4, 15), Carbon::create(2026, 4, 10), 'tarjeta'],
        ];
        foreach ($pagosPlan as [$est, $concepto, $monto, $estado, $venc, $pago, $metodo]) {
            $existe = Pago::where('id_estudiante', $est)
                ->where('concepto', $concepto)
                ->where('fecha_vencimiento', $venc->toDateString())
                ->exists();
            if ($existe) continue;
            Pago::create([
                'id_estudiante' => $est,
                'concepto' => $concepto,
                'monto' => $monto,
                'estado' => $estado,
                'fecha_vencimiento' => $venc,
                'fecha_pago' => $pago,
                'metodo_pago' => $metodo,
                'moneda' => 'PEN',
                'referencia' => 'INEI-'.strtoupper(Str::random(10)),
            ]);
        }

        // 20. Respuestas de evaluación (5+) -----------------------------------
        if ($evalAlgebra) {
            $preguntasEval = Pregunta::where('tarea_id', $evalAlgebra->id)->orderBy('numero')->get();
            $estudiantesQueRespondieron = [$diego, $andre, $camila];

            foreach ($estudiantesQueRespondieron as $est) {
                if (!$est) continue;
                $entregaEval = EntregaTarea::firstOrCreate(
                    ['tarea_id' => $evalAlgebra->id, 'estudiante_id' => $est->id],
                    ['contenido' => 'Evaluación rendida online.', 'fecha_entrega' => Carbon::create(2026, 5, 24, 18, 0), 'estado' => 'entregada']
                );

                $totalPuntaje = 0;
                foreach ($preguntasEval as $p) {
                    $respuesta = match ($p->numero) {
                        1 => 'x = 4',
                        2 => $est === $diego ? '2x - 7' : '2x - 3',
                        3 => '(x-3)(x+3)',
                        4 => 'Es una ecuación de primer grado donde la incógnita tiene exponente 1.',
                        5 => '5',
                        default => '',
                    };
                    $correcta = $p->respuesta_correcta !== null && Str::lower(trim($respuesta)) === Str::lower(trim($p->respuesta_correcta));
                    $puntajeObt = $correcta ? (float) $p->puntaje : 0;
                    $totalPuntaje += $puntajeObt;
                    RespuestaEvaluacion::firstOrCreate(
                        ['tarea_id' => $evalAlgebra->id, 'pregunta_id' => $p->id, 'estudiante_id' => $est->id],
                        ['respuesta' => $respuesta, 'correcta' => $correcta, 'puntaje_obtenido' => $puntajeObt]
                    );
                }

                Calificacion::firstOrCreate(
                    ['entrega_id' => $entregaEval->id],
                    ['puntaje' => $totalPuntaje, 'observacion' => 'Autocalificado por el sistema.', 'docente_id' => $carlos->id, 'fecha_registro' => Carbon::create(2026, 5, 24, 18, 5)]
                );
            }
        }

        // 21. Solicitudes de matrícula (5+) ----------------------------------
        $solicitudesPlan = [
            // [padre, dni, nombres, apellidos, grado, parentesco, estado, motivo/obs]
            [$roberto,  '73100001', 'Lucía',    'Rivera Solís',   '1ro', 'padre',     'pendiente', null],
            [$patricia, '73100002', 'Daniel',   'Solís Aguilar',  '2do', 'madre',     'pendiente', null],
            [$fernando, '73100003', 'Camilo',   'Vargas Lima',    '1ro', 'padre',     'observada', 'Falta partida de nacimiento legible.'],
            [$monica,   '73100004', 'Renata',   'Pinto Salazar',  '3ro', 'madre',     'aprobada',  null],
            [$hugo,     '73100005', 'Joaquín',  'Flores Romero',  '2do', 'tutor',     'rechazada', 'DNI del estudiante ilegible y acta no corresponde al grado solicitado.'],
            [$julian,   '73100006', 'Sofía',    'Quispe Reyes',   '1ro', 'apoderado', 'pendiente', null],
        ];
        foreach ($solicitudesPlan as [$padre, $dni, $nom, $ape, $grado, $par, $estado, $obs]) {
            if (!$padre) continue;
            $existe = SolicitudMatricula::where('padre_id', $padre->id)
                ->where('estudiante_dni', $dni)->exists();
            if ($existe) continue;

            $s = SolicitudMatricula::create([
                'padre_id' => $padre->id,
                'estudiante_dni' => $dni,
                'estudiante_nombres' => $nom,
                'estudiante_apellidos' => $ape,
                'estudiante_fecha_nacimiento' => Carbon::create(2015, rand(1, 12), rand(1, 28)),
                'estudiante_genero' => rand(0, 1) ? 'F' : 'M',
                'grado_solicitado' => $grado,
                'parentesco' => $par,
                'anio_lectivo' => '2026',
                'estado' => $estado,
                'motivo_rechazo' => $estado === 'rechazada' ? $obs : null,
                'observaciones_admin' => $estado === 'observada' ? $obs : null,
                'fecha_solicitud' => now()->subDays(rand(1, 10)),
                'fecha_revision' => in_array($estado, ['aprobada', 'rechazada', 'observada']) ? now()->subDays(rand(0, 3)) : null,
                'revisado_por' => in_array($estado, ['aprobada', 'rechazada', 'observada']) ? $admin->id : null,
            ]);

            // Crear 2 documentos dummy (apuntan a /storage/solicitudes_matricula/{id}/...)
            foreach (['dni_estudiante', 'partida_nacimiento'] as $tipo) {
                \App\Models\DocumentoMatricula::create([
                    'solicitud_id' => $s->id,
                    'tipo' => $tipo,
                    'nombre_original' => $tipo.'_'.$dni.'.pdf',
                    'archivo_url' => '/storage/solicitudes_matricula/'.$s->id.'/'.$tipo.'.pdf',
                    'tamano_kb' => rand(80, 1200),
                    'fecha_subida' => $s->fecha_solicitud,
                ]);
            }
        }

        // 22. Extender datos de demo a 50+ registros por tabla ------------------
        $extraNames = ['Alex', 'Beatriz', 'Carlos', 'Denise', 'Eduardo', 'Fernanda', 'Gabriel', 'Helena', 'Iván', 'Juliana', 'Kevin', 'Laura', 'Marcelo', 'Natalia', 'Óscar', 'Patricia', 'Ramiro', 'Sara', 'Tomás', 'Úrsula', 'Valeria', 'Walter', 'Ximena', 'Yolanda', 'Zoe'];
        $extraLastNames = ['Rojas', 'Díaz', 'Torres', 'Salazar', 'Paredes', 'Castillo', 'Sánchez', 'Quispe', 'Flores', 'Vargas', 'López', 'González', 'Mendoza', 'Ramos', 'Cárdenas'];
        $estadosPago = ['pendiente', 'pagado', 'vencido'];
        $tiposTarea = ['tarea', 'evaluacion', 'examen'];
        $asignacionesFechas = ['2026-05-01', '2026-05-03', '2026-05-05', '2026-05-07', '2026-05-09'];

        for ($i = 1; $i <= 45; $i++) {
            $dni = '721'.str_pad(10000 + $i, 5, '0', STR_PAD_LEFT);
            $nom = $extraNames[$i % count($extraNames)];
            $ape = $extraLastNames[$i % count($extraLastNames)];
            $grado = ['1ro', '2do', '3ro', '4to', '5to'][$i % 5];
            $seccion = ['A', 'B', 'C'][$i % 3];
            $email = Str::lower(Str::slug("$nom.$ape.$i", '.')).'@inei46.edu.pe';

            $user = User::firstOrCreate(
                ['dni' => $dni],
                [
                    'nombres' => $nom,
                    'apellidos' => $ape,
                    'email' => $email,
                    'password' => 'estud1234',
                    'rol_id' => $estudRol->id,
                    'grado' => $grado,
                    'seccion' => $seccion,
                    'estado' => true,
                ]
            );

            Estudiante::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'codigo_estudiante' => 'EST2026'.str_pad($i + 3, 4, '0', STR_PAD_LEFT),
                    'fecha_nacimiento' => Carbon::create(2011 + ($i % 5), rand(1, 12), rand(1, 28)),
                    'genero' => $i % 2 === 0 ? 'masculino' : 'femenino',
                    'direccion' => "Calle Demo $i, Lima",
                    'grado' => $grado,
                    'seccion' => $seccion,
                ]
            );
        }

        for ($i = 1; $i <= 45; $i++) {
            $dni = '321'.str_pad(10000 + $i, 5, '0', STR_PAD_LEFT);
            $nom = $extraNames[($i + 5) % count($extraNames)];
            $ape = $extraLastNames[($i + 7) % count($extraLastNames)];
            $email = Str::lower(Str::slug("$nom.$ape.$i", '.')).'@familia.inei46.edu.pe';

            $user = User::firstOrCreate(
                ['dni' => $dni],
                [
                    'nombres' => $nom,
                    'apellidos' => $ape,
                    'email' => $email,
                    'password' => 'padre1234',
                    'rol_id' => $padreRol->id,
                    'telefono' => '98'.str_pad(100000 + $i, 6, '0', STR_PAD_LEFT),
                    'estado' => true,
                ]
            );

            Padre::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'ocupacion' => ['Empleado', 'Comerciante', 'Técnico', 'Profesor'][$i % 4],
                    'parentesco' => ['padre', 'madre', 'tutor', 'apoderado'][$i % 4],
                    'estado' => true,
                ]
            );
        }

        $estudiantesAll = User::where('rol_id', $estudRol->id)->get();
        $padresAll = User::where('rol_id', $padreRol->id)->get();
        $docentesAll = User::where('rol_id', $docenteRol->id)->get();
        $cursoList = Curso::all();

        foreach ($estudiantesAll as $index => $est) {
            $curso = $cursoList[$index % $cursoList->count()];
            Matricula::firstOrCreate(
                ['estudiante_id' => $est->id, 'curso_id' => $curso->id],
                [
                    'fecha_matricula' => Carbon::create(2026, 5, 1)->addDays($index % 20),
                    'estado' => 'activa',
                ]
            );
        }

        for ($i = 1; $i <= 50; $i++) {
            $curso = $cursoList[$i % $cursoList->count()];
            $titulo = "Actividad demo #$i - {$curso->codigo}";
            $tipo = $tiposTarea[$i % count($tiposTarea)];
            $tarea = Tarea::firstOrCreate(
                ['curso_id' => $curso->id, 'titulo' => $titulo],
                [
                    'tipo' => $tipo,
                    'descripcion' => "Tarea generada para demo número $i.",
                    'fecha_limite' => Carbon::create(2026, 5, 10)->addDays($i),
                    'puntaje_maximo' => 20,
                    'publicada' => true,
                ]
            );
            $student = $estudiantesAll[$i % $estudiantesAll->count()];
            $entrega = EntregaTarea::firstOrCreate(
                ['tarea_id' => $tarea->id, 'estudiante_id' => $student->id],
                [
                    'contenido' => "Entrega demo de $student->nombres para la tarea $titulo.",
                    'fecha_entrega' => Carbon::create(2026, 5, 5)->addDays($i % 20),
                    'estado' => 'entregada',
                ]
            );
            Calificacion::firstOrCreate(
                ['entrega_id' => $entrega->id],
                [
                    'puntaje' => 10 + ($i % 11),
                    'observacion' => 'Calificación de demostración.',
                    'docente_id' => $docentesAll[$i % $docentesAll->count()]->id,
                    'fecha_registro' => Carbon::create(2026, 5, 6)->addDays($i % 20),
                ]
            );
        }

        $fechasAsistencia = collect(['2026-05-10', '2026-05-11', '2026-05-12', '2026-05-13', '2026-05-14']);
        foreach ($estudiantesAll->take(10) as $estIndex => $est) {
            foreach ($fechasAsistencia as $dateIndex => $fecha) {
                Asistencia::firstOrCreate(
                    ['estudiante_id' => $est->id, 'curso_id' => $cursoList[$estIndex % $cursoList->count()]->id, 'fecha' => $fecha],
                    [
                        'estado' => ['presente', 'tarde', 'ausente'][$dateIndex % 3],
                        'observacion' => $dateIndex % 3 === 2 ? 'Falta de demostración' : null,
                        'registrado_por' => $docentesAll[$estIndex % $docentesAll->count()]->id,
                    ]
                );
            }
        }

        foreach ($estudiantesAll->take(50) as $i => $est) {
            $estado = $estadosPago[$i % count($estadosPago)];
            $monto = 250 + ($i % 4) * 50;
            $fechaVenc = Carbon::create(2026, 5, 1)->addDays($i);
            Pago::firstOrCreate(
                ['id_estudiante' => $est->id, 'concepto' => "Pensión demo #".($i + 1), 'fecha_vencimiento' => $fechaVenc->toDateString()],
                [
                    'monto' => $monto,
                    'estado' => $estado,
                    'moneda' => 'PEN',
                    'fecha_pago' => $estado === 'pagado' ? $fechaVenc->copy()->subDays(2) : null,
                    'metodo_pago' => $estado === 'pagado' ? 'transferencia' : null,
                    'referencia' => 'INEI-'.strtoupper(Str::random(10)),
                ]
            );
        }

        for ($i = 1; $i <= 50; $i++) {
            $est = $estudiantesAll[$i % $estudiantesAll->count()];
            $doc = $docentesAll[$i % $docentesAll->count()];
            $padre = $padresAll[$i % $padresAll->count()];

            Observacion::firstOrCreate(
                ['id_estudiante' => $est->id, 'descripcion' => "Observación demo #$i"],
                [
                    'id_docente' => $doc->id,
                    'fecha' => Carbon::create(2026, 5, 1)->addDays($i % 20),
                    'tipo' => ['academica', 'conducta', 'asistencia', 'otra'][$i % 4],
                    'prioridad' => ['baja', 'media', 'alta'][$i % 3],
                ]
            );

            Citacion::firstOrCreate(
                ['id_padre' => $padre->id, 'id_docente' => $doc->id, 'fecha' => Carbon::create(2026, 5, 2)->addDays($i % 20), 'motivo' => "Motivo demo #$i"],
                [
                    'id_estudiante' => $est->id,
                    'hora' => sprintf('%02d:00', 8 + ($i % 8)),
                    'estado' => ['pendiente', 'confirmada', 'cancelada', 'completada'][$i % 4],
                ]
            );
        }

        for ($i = 1; $i <= 50; $i++) {
            $emisor = $docentesAll[$i % $docentesAll->count()];
            $receptores = $padresAll->slice($i % $padresAll->count(), 3)->values();
            if ($receptores->isEmpty()) {
                $receptores = $padresAll->take(3);
            }
            $mensaje = Mensaje::firstOrCreate(
                ['id_usuario_emisor' => $emisor->id, 'asunto' => "Comunicación demo #$i"],
                ['contenido' => "Contenido del mensaje demo número $i.", 'fecha_envio' => Carbon::create(2026, 5, 3)->addDays($i % 20), 'estado' => 'enviado']
            );
            foreach ($receptores as $receptor) {
                MensajeDestinatario::firstOrCreate(
                    ['id_mensaje' => $mensaje->id_mensaje, 'id_usuario_destinatario' => $receptor->id],
                    ['leido' => $i % 2 === 0]
                );
            }
        }

        for ($i = 1; $i <= 50; $i++) {
            $noti = Notificacion::firstOrCreate(
                ['titulo' => "Notificación demo #$i", 'tipo' => ['tarea', 'pago', 'calificacion', 'asistencia'][$i % 4]],
                ['mensaje' => "Mensaje de notificación demo número $i.", 'fecha_envio' => now()->subDays($i % 15)]
            );
            $usuariosDestino = $estudiantesAll->slice($i % $estudiantesAll->count(), 4)->values();
            if ($usuariosDestino->isEmpty()) {
                $usuariosDestino = $estudiantesAll->take(4);
            }
            foreach ($usuariosDestino as $usuario) {
                NotificacionUsuario::firstOrCreate(
                    ['id_notificacion' => $noti->id_notificacion, 'id_usuario' => $usuario->id],
                    ['leido' => $i % 2 === 1]
                );
            }
        }

        $this->command->info('DemoDataSeeder completado. Todas las tablas tienen 5+ registros y se agregaron 50+ filas de demo adicionales.');
    }
}
