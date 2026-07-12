<?php

namespace App\Http\Controllers;

use App\Http\Controllers\MatriculaController;
use App\Models\DocumentoMatricula;
use App\Models\Notificacion;
use App\Models\NotificacionUsuario;
use App\Models\Rol;
use App\Models\SolicitudMatricula;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SolicitudMatriculaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SolicitudMatricula::with(['padre:id,dni,nombres,apellidos,email', 'estudiante:id,dni,nombres,apellidos,email', 'documentos']);

        if ($request->filled('padre_id')) {
            $query->where('padre_id', (int) $request->query('padre_id'));
        }
        if ($request->filled('estado')) {
            $query->where('estado', $request->query('estado'));
        }

        $solicitudes = $query->orderByDesc('fecha_solicitud')->get()->map(fn ($s) => $this->serializar($s));

        $contadoresEstado = SolicitudMatricula::select('estado', DB::raw('COUNT(*) as n'))
            ->groupBy('estado')->pluck('n', 'estado');

        return response()->json([
            'solicitudes' => $solicitudes,
            'contadores' => [
                'pendiente'  => (int) ($contadoresEstado['pendiente']  ?? 0),
                'observada'  => (int) ($contadoresEstado['observada']  ?? 0),
                'aprobada'   => (int) ($contadoresEstado['aprobada']   ?? 0),
                'rechazada'  => (int) ($contadoresEstado['rechazada']  ?? 0),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $s = SolicitudMatricula::with(['padre', 'estudiante', 'revisor', 'documentos'])->findOrFail($id);
        return response()->json(['solicitud' => $this->serializar($s, true)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'padre_id' => ['required', 'exists:users,id'],
            'estudiante_dni' => ['required', 'string', 'size:8'],
            'estudiante_nombres' => ['required', 'string', 'max:80'],
            'estudiante_apellidos' => ['required', 'string', 'max:80'],
            'estudiante_fecha_nacimiento' => ['nullable', 'date', 'before:today'],
            'estudiante_genero' => ['nullable', 'in:M,F'],
            'direccion_estudiante' => ['nullable', 'string', 'max:250'],
            'nivel_educativo' => ['nullable', Rule::in(['inicial', 'primaria', 'secundaria'])],
            'telefono_contacto' => ['nullable', 'string', 'max:20'],
            'condicion' => ['nullable', Rule::in(['nuevo_ingreso', 'traslado', 'reincorporacion'])],
            'observaciones_padre' => ['nullable', 'string', 'max:1000'],
            'grado_solicitado' => ['required', 'string', 'max:8'],
            'seccion_solicitada' => ['nullable', 'string', 'max:4'],
            'parentesco' => ['required', Rule::in(['padre', 'madre', 'tutor', 'apoderado'])],
            'anio_lectivo' => ['nullable', 'string', 'size:4'],
            'documentos' => ['nullable', 'array'],
            'documentos.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'documentos_tipos' => ['nullable', 'array'],
            'documentos_tipos.*' => ['string', Rule::in([
                'dni_estudiante', 'dni_padre', 'acta_estudios',
                'partida_nacimiento', 'foto_estudiante',
                'constancia_domicilio', 'otros',
            ])],
        ]);

        $padre = User::with('rol')->findOrFail($data['padre_id']);
        if ($padre->rol?->nombre !== 'padre') {
            return response()->json(['message' => 'El usuario solicitante debe tener rol padre.'], 422);
        }

        $solicitud = DB::transaction(function () use ($data, $request, $padre) {
            $s = SolicitudMatricula::create([
                'padre_id' => $padre->id,
                'estudiante_dni' => $data['estudiante_dni'],
                'estudiante_nombres' => $data['estudiante_nombres'],
                'estudiante_apellidos' => $data['estudiante_apellidos'],
                'estudiante_fecha_nacimiento' => $data['estudiante_fecha_nacimiento'] ?? null,
                'estudiante_genero' => $data['estudiante_genero'] ?? null,
                'direccion_estudiante' => $data['direccion_estudiante'] ?? null,
                'nivel_educativo' => $data['nivel_educativo'] ?? 'secundaria',
                'telefono_contacto' => $data['telefono_contacto'] ?? $padre->telefono,
                'condicion' => $data['condicion'] ?? 'nuevo_ingreso',
                'observaciones_padre' => $data['observaciones_padre'] ?? null,
                'grado_solicitado' => $data['grado_solicitado'],
                'seccion_solicitada' => $data['seccion_solicitada'] ?? null,
                'parentesco' => $data['parentesco'],
                'anio_lectivo' => $data['anio_lectivo'] ?? '2026',
                'estado' => 'pendiente',
                'fecha_solicitud' => now(),
            ]);

            $archivos = $request->file('documentos', []);
            $tipos = $data['documentos_tipos'] ?? [];
            foreach ($archivos as $i => $archivo) {
                $tipo = $tipos[$i] ?? 'otros';
                $path = $archivo->store("solicitudes_matricula/{$s->id}", 'public');
                DocumentoMatricula::create([
                    'solicitud_id' => $s->id,
                    'tipo' => $tipo,
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'archivo_url' => Storage::url($path),
                    'tamano_kb' => (int) ceil($archivo->getSize() / 1024),
                    'fecha_subida' => now(),
                ]);
            }

            return $s;
        });

        return response()->json([
            'solicitud' => $this->serializar($solicitud->fresh(['padre', 'documentos']), true),
        ], 201);
    }

    public function agregarDocumentos(int $id, Request $request): JsonResponse
    {
        $solicitud = SolicitudMatricula::findOrFail($id);
        if (!in_array($solicitud->estado, ['pendiente', 'observada'], true)) {
            return response()->json(['message' => 'No se pueden agregar documentos a una solicitud ya resuelta.'], 422);
        }

        $request->validate([
            'documentos' => ['required', 'array', 'min:1'],
            'documentos.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'documentos_tipos' => ['required', 'array'],
            'documentos_tipos.*' => ['string', Rule::in([
                'dni_estudiante', 'dni_padre', 'acta_estudios',
                'partida_nacimiento', 'foto_estudiante',
                'constancia_domicilio', 'otros',
            ])],
        ]);

        $archivos = $request->file('documentos');
        $tipos = $request->input('documentos_tipos');
        foreach ($archivos as $i => $archivo) {
            $tipo = $tipos[$i] ?? 'otros';
            $path = $archivo->store("solicitudes_matricula/{$solicitud->id}", 'public');
            DocumentoMatricula::create([
                'solicitud_id' => $solicitud->id,
                'tipo' => $tipo,
                'nombre_original' => $archivo->getClientOriginalName(),
                'archivo_url' => Storage::url($path),
                'tamano_kb' => (int) ceil($archivo->getSize() / 1024),
                'fecha_subida' => now(),
            ]);
        }

        if ($solicitud->estado === 'observada') {
            $solicitud->estado = 'pendiente';
            $solicitud->save();
        }

        return response()->json([
            'solicitud' => $this->serializar($solicitud->fresh(['documentos']), true),
            'message' => 'Documentos agregados.',
        ]);
    }

    public function aprobar(int $id, Request $request): JsonResponse
    {
        $solicitud = SolicitudMatricula::findOrFail($id);
        if ($solicitud->estado === 'aprobada') {
            return response()->json(['message' => 'Esta solicitud ya fue aprobada.'], 422);
        }

        $data = $request->validate([
            'revisor_id' => ['required', 'exists:users,id'],
            'grado' => ['required', 'string', 'max:8'],
            'seccion' => ['required', 'string', 'max:4'],
        ]);

        $revisor = User::with('rol')->findOrFail($data['revisor_id']);
        if ($revisor->rol?->nombre !== 'admin') {
            return response()->json(['message' => 'Solo un administrador puede aprobar solicitudes.'], 403);
        }

        $rolEstudiante = Rol::where('nombre', 'estudiante')->firstOrFail();

        $autoMatricula = ['creadas' => 0, 'ya_existian' => 0, 'cursos' => []];

        $resultado = DB::transaction(function () use ($solicitud, $data, $revisor, $rolEstudiante, &$autoMatricula) {
            // 1. Crear o reutilizar usuario estudiante por DNI
            $estudiante = User::where('dni', $solicitud->estudiante_dni)->first();
            $passwordTemporal = null;

            if (!$estudiante) {
                $emailBase = strtolower(
                    str_replace(' ', '.', $solicitud->estudiante_nombres).'.'.
                    explode(' ', strtolower(trim($solicitud->estudiante_apellidos)))[0]
                );
                $emailFinal = $emailBase.'@inei46.edu.pe';
                $sufijo = 1;
                while (User::where('email', $emailFinal)->exists()) {
                    $emailFinal = $emailBase.$sufijo.'@inei46.edu.pe';
                    $sufijo++;
                }

                $passwordTemporal = $solicitud->estudiante_dni;
                $estudiante = User::create([
                    'dni' => $solicitud->estudiante_dni,
                    'nombres' => $solicitud->estudiante_nombres,
                    'apellidos' => $solicitud->estudiante_apellidos,
                    'email' => $emailFinal,
                    'password' => $passwordTemporal,
                    'rol_id' => $rolEstudiante->id,
                    'grado' => $data['grado'],
                    'seccion' => $data['seccion'],
                    'estado' => true,
                ]);
            } else {
                // Si ya existe, actualizar grado/sección
                $estudiante->grado = $data['grado'];
                $estudiante->seccion = $data['seccion'];
                if ($estudiante->rol_id !== $rolEstudiante->id) {
                    $estudiante->rol_id = $rolEstudiante->id;
                }
                $estudiante->save();
            }

            // 2. Crear vínculo padre-estudiante si no existe
            DB::table('padre_estudiante')->updateOrInsert(
                ['padre_id' => $solicitud->padre_id, 'estudiante_id' => $estudiante->id],
                ['parentesco' => $solicitud->parentesco, 'updated_at' => now(), 'created_at' => now()]
            );

            // 3. Actualizar solicitud + generar código único de matrícula
            $solicitud->estado = 'aprobada';
            $solicitud->estudiante_id = $estudiante->id;
            $solicitud->seccion_solicitada = $data['seccion'];
            $solicitud->grado_solicitado = $data['grado'];
            $solicitud->fecha_revision = now();
            $solicitud->revisado_por = $revisor->id;
            if (!$solicitud->codigo_matricula) {
                // Patrón: MTR-2026-XXXXXX
                $solicitud->codigo_matricula = 'MTR-'.$solicitud->anio_lectivo.'-'.strtoupper(Str::random(6));
            }
            $solicitud->save();

            // 4. Auto-matrícula en los cursos del grado-sección
            $autoMatricula = MatriculaController::autoMatricularEstudiante($estudiante);

            // 5. Notificación + comunicado al padre con las credenciales de acceso.
            //    Seguridad: la contraseña literal nunca se persiste en el texto; la
            //    temporal es el DNI del estudiante, dato que el propio padre registró.
            $mensajeCursos = $autoMatricula['creadas'] > 0
                ? "Quedó inscrito automáticamente en {$autoMatricula['creadas']} curso(s) del grado. "
                : 'Aún no hay cursos publicados para este grado-sección. ';

            $textoCredenciales = $passwordTemporal
                ? "Usuario de acceso al aula virtual: {$estudiante->email}. Contraseña temporal: el DNI del estudiante. Debe cambiarla desde Perfil en su primer ingreso."
                : "El estudiante ya contaba con usuario: {$estudiante->email}.";

            $n = Notificacion::create([
                'titulo' => 'Solicitud de matrícula aprobada',
                'mensaje' => "Tu hijo(a) {$estudiante->nombres} {$estudiante->apellidos} fue asignado a {$data['grado']}-{$data['seccion']}. "
                    .$mensajeCursos.$textoCredenciales,
                'tipo' => 'matricula',
                'fecha_envio' => now(),
            ]);
            NotificacionUsuario::create([
                'id_notificacion' => $n->id_notificacion,
                'id_usuario' => $solicitud->padre_id,
                'leido' => false,
            ]);

            // Comunicado interno (bandeja del padre en "Comunicados"), enviado por el admin revisor.
            $com = \App\Models\Mensaje::create([
                'id_usuario_emisor' => $revisor->id,
                'asunto' => "Matrícula aprobada — acceso de {$estudiante->nombres} {$estudiante->apellidos}",
                'contenido' => "¡Bienvenido(a)! La solicitud de matrícula fue aprobada y tu hijo(a) fue asignado(a) a {$data['grado']}-{$data['seccion']}. "
                    .$mensajeCursos.$textoCredenciales
                    .($solicitud->codigo_matricula ? " Código de matrícula: {$solicitud->codigo_matricula}." : ''),
                'fecha_envio' => now(),
                'estado' => 'enviado',
            ]);
            \App\Models\MensajeDestinatario::create([
                'id_mensaje' => $com->id_mensaje,
                'id_usuario_destinatario' => $solicitud->padre_id,
                'leido' => false,
            ]);

            return [
                'solicitud' => $solicitud,
                'estudiante' => $estudiante,
                'password_temporal' => $passwordTemporal,
            ];
        });

        return response()->json([
            'message' => 'Solicitud aprobada.',
            'solicitud' => $this->serializar($resultado['solicitud']->fresh(['padre', 'estudiante', 'revisor', 'documentos']), true),
            'estudiante' => [
                'id' => $resultado['estudiante']->id,
                'email' => $resultado['estudiante']->email,
            ],
            'password_temporal' => $resultado['password_temporal'],
            'auto_matricula' => $autoMatricula,
        ]);
    }

    public function rechazar(int $id, Request $request): JsonResponse
    {
        $solicitud = SolicitudMatricula::findOrFail($id);
        if ($solicitud->estado === 'aprobada') {
            return response()->json(['message' => 'No se puede rechazar una solicitud ya aprobada.'], 422);
        }

        $data = $request->validate([
            'revisor_id' => ['required', 'exists:users,id'],
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $solicitud->estado = 'rechazada';
        $solicitud->motivo_rechazo = $data['motivo'];
        $solicitud->revisado_por = $data['revisor_id'];
        $solicitud->fecha_revision = now();
        $solicitud->save();

        $this->notificar(
            $solicitud->padre_id,
            'Solicitud de matrícula rechazada',
            "Tu solicitud para matricular a {$solicitud->estudiante_nombres} {$solicitud->estudiante_apellidos} fue rechazada. Motivo: {$data['motivo']}",
            'matricula'
        );

        return response()->json([
            'message' => 'Solicitud rechazada.',
            'solicitud' => $this->serializar($solicitud->fresh(['padre', 'documentos']), true),
        ]);
    }

    public function observar(int $id, Request $request): JsonResponse
    {
        $solicitud = SolicitudMatricula::findOrFail($id);
        if ($solicitud->estado === 'aprobada' || $solicitud->estado === 'rechazada') {
            return response()->json(['message' => 'No se puede observar una solicitud ya resuelta.'], 422);
        }

        $data = $request->validate([
            'revisor_id' => ['required', 'exists:users,id'],
            'observaciones' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $solicitud->estado = 'observada';
        $solicitud->observaciones_admin = $data['observaciones'];
        $solicitud->revisado_por = $data['revisor_id'];
        $solicitud->fecha_revision = now();
        $solicitud->save();

        $this->notificar(
            $solicitud->padre_id,
            'Tu solicitud requiere documentos adicionales',
            "Para continuar con la matrícula de {$solicitud->estudiante_nombres} {$solicitud->estudiante_apellidos}: {$data['observaciones']}",
            'matricula'
        );

        return response()->json([
            'message' => 'Solicitud observada.',
            'solicitud' => $this->serializar($solicitud->fresh(['padre', 'documentos']), true),
        ]);
    }

    private function notificar(int $userId, string $titulo, string $mensaje, string $tipo): void
    {
        $n = Notificacion::create([
            'titulo' => $titulo, 'mensaje' => $mensaje, 'tipo' => $tipo, 'fecha_envio' => now(),
        ]);
        NotificacionUsuario::create([
            'id_notificacion' => $n->id_notificacion, 'id_usuario' => $userId, 'leido' => false,
        ]);
    }

    private function serializar(SolicitudMatricula $s, bool $detallado = false): array
    {
        return [
            'id' => $s->id,
            'estado' => $s->estado,
            'padre' => $s->padre ? [
                'id' => $s->padre->id,
                'dni' => $s->padre->dni,
                'nombres' => $s->padre->nombres,
                'apellidos' => $s->padre->apellidos,
                'email' => $s->padre->email,
            ] : null,
            'estudiante_id' => $s->estudiante_id,
            'estudiante' => [
                'dni' => $s->estudiante_dni,
                'nombres' => $s->estudiante_nombres,
                'apellidos' => $s->estudiante_apellidos,
                'fecha_nacimiento' => $s->estudiante_fecha_nacimiento?->toDateString(),
                'genero' => $s->estudiante_genero,
                'direccion' => $s->direccion_estudiante,
                // Usuario del aula virtual (existe solo cuando la solicitud fue aprobada)
                'email_acceso' => $s->estudiante?->email,
            ],
            'nivel_educativo' => $s->nivel_educativo,
            'telefono_contacto' => $s->telefono_contacto,
            'condicion' => $s->condicion,
            'observaciones_padre' => $s->observaciones_padre,
            'codigo_matricula' => $s->codigo_matricula,
            'grado_solicitado' => $s->grado_solicitado,
            'seccion_solicitada' => $s->seccion_solicitada,
            'parentesco' => $s->parentesco,
            'anio_lectivo' => $s->anio_lectivo,
            'motivo_rechazo' => $s->motivo_rechazo,
            'observaciones_admin' => $s->observaciones_admin,
            'fecha_solicitud' => $s->fecha_solicitud?->toIso8601String(),
            'fecha_revision' => $s->fecha_revision?->toIso8601String(),
            'revisado_por' => $detallado && $s->revisor ? [
                'id' => $s->revisor->id,
                'nombres' => $s->revisor->nombres,
                'apellidos' => $s->revisor->apellidos,
            ] : null,
            'documentos' => $s->documentos->map(fn ($d) => [
                'id' => $d->id,
                'tipo' => $d->tipo,
                'nombre_original' => $d->nombre_original,
                'archivo_url' => $d->archivo_url,
                'tamano_kb' => $d->tamano_kb,
                'fecha_subida' => $d->fecha_subida?->toIso8601String(),
            ])->values(),
            'documentos_count' => $s->documentos->count(),
        ];
    }
}
