<?php

namespace Database\Seeders;

use App\Models\Calificacion;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\EntregaTarea;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\Padre;
use App\Models\Rol;
use App\Models\Tarea;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin   = Rol::create(['nombre' => 'admin',      'descripcion' => 'Administrador del sistema']);
        $docente = Rol::create(['nombre' => 'docente',    'descripcion' => 'Docente del colegio']);
        $estud   = Rol::create(['nombre' => 'estudiante', 'descripcion' => 'Estudiante matriculado']);
        $padre   = Rol::create(['nombre' => 'padre',      'descripcion' => 'Padre o tutor']);

        $marco = User::create([
            'dni' => '70112233', 'nombres' => 'Marco', 'apellidos' => 'Gonzáles del Valle',
            'email' => 'admin@inei46.edu.pe', 'password' => 'admin1234',
            'rol_id' => $admin->id,
        ]);

        $carlos = User::create([
            'dni' => '40556677', 'nombres' => 'Carlos', 'apellidos' => 'García López',
            'email' => 'carlos.garcia@inei46.edu.pe', 'password' => 'docente1234',
            'rol_id' => $docente->id,
        ]);
        Docente::create([
            'user_id' => $carlos->id, 'codigo_docente' => 'DOC001',
            'especialidad' => 'Matemáticas', 'profesion' => 'Lic. Educación Matemática',
            'fecha_ingreso' => '2018-03-01',
        ]);

        $lucia = User::create([
            'dni' => '41223344', 'nombres' => 'Lucía', 'apellidos' => 'Mendoza Rojas',
            'email' => 'lucia.mendoza@inei46.edu.pe', 'password' => 'docente1234',
            'rol_id' => $docente->id,
        ]);
        Docente::create([
            'user_id' => $lucia->id, 'codigo_docente' => 'DOC002',
            'especialidad' => 'Comunicación', 'profesion' => 'Lic. Lengua y Literatura',
            'fecha_ingreso' => '2019-03-01',
        ]);

        $juan = User::create([
            'dni' => '42334455', 'nombres' => 'Juan', 'apellidos' => 'Ramírez Soto',
            'email' => 'juan.ramirez@inei46.edu.pe', 'password' => 'docente1234',
            'rol_id' => $docente->id,
        ]);
        Docente::create([
            'user_id' => $juan->id, 'codigo_docente' => 'DOC003',
            'especialidad' => 'Ciencia y Tecnología', 'profesion' => 'Lic. Biología',
            'fecha_ingreso' => '2020-03-01',
        ]);

        $ana = User::create([
            'dni' => '43445566', 'nombres' => 'Ana', 'apellidos' => 'Castro Linares',
            'email' => 'ana.castro@inei46.edu.pe', 'password' => 'docente1234',
            'rol_id' => $docente->id,
        ]);
        Docente::create([
            'user_id' => $ana->id, 'codigo_docente' => 'DOC004',
            'especialidad' => 'Historia', 'profesion' => 'Lic. Historia y Geografía',
            'fecha_ingreso' => '2017-03-01',
        ]);

        $sofia = User::create([
            'dni' => '44556677', 'nombres' => 'Sofía', 'apellidos' => 'Torres Bravo',
            'email' => 'sofia.torres@inei46.edu.pe', 'password' => 'docente1234',
            'rol_id' => $docente->id,
        ]);
        Docente::create([
            'user_id' => $sofia->id, 'codigo_docente' => 'DOC005',
            'especialidad' => 'Inglés', 'profesion' => 'Lic. Idiomas',
            'fecha_ingreso' => '2021-03-01',
        ]);

        $maria = User::create([
            'dni' => '71283945', 'nombres' => 'María Fernanda', 'apellidos' => 'Quispe Rojas',
            'email' => 'maria.quispe@inei46.edu.pe', 'password' => 'estud1234',
            'rol_id' => $estud->id, 'grado' => '3ro', 'seccion' => 'A',
        ]);
        Estudiante::create([
            'user_id' => $maria->id, 'codigo_estudiante' => 'EST2026001',
            'fecha_nacimiento' => '2012-04-15', 'genero' => 'femenino',
            'direccion' => 'Av. Los Próceres 123, Lima',
            'grado' => '3ro', 'seccion' => 'A',
        ]);

        $diego = User::create([
            'dni' => '71382846', 'nombres' => 'Diego', 'apellidos' => 'Sánchez Vega',
            'email' => 'diego.sanchez@inei46.edu.pe', 'password' => 'estud1234',
            'rol_id' => $estud->id, 'grado' => '3ro', 'seccion' => 'A',
        ]);
        Estudiante::create([
            'user_id' => $diego->id, 'codigo_estudiante' => 'EST2026002',
            'fecha_nacimiento' => '2012-06-22', 'genero' => 'masculino',
            'grado' => '3ro', 'seccion' => 'A',
        ]);

        $andre = User::create([
            'dni' => '71493847', 'nombres' => 'Andre', 'apellidos' => 'Huillca Loco',
            'email' => 'andre.huillca@inei46.edu.pe', 'password' => 'estud1234',
            'rol_id' => $estud->id, 'grado' => '3ro', 'seccion' => 'A',
        ]);
        Estudiante::create([
            'user_id' => $andre->id, 'codigo_estudiante' => 'EST2026003',
            'fecha_nacimiento' => '2012-09-10', 'genero' => 'masculino',
            'grado' => '3ro', 'seccion' => 'A',
        ]);

        $julian = User::create([
            'dni' => '32445566', 'nombres' => 'Julián', 'apellidos' => 'Quispe Mamani',
            'email' => 'julian.quispe@gmail.com', 'password' => 'padre1234',
            'rol_id' => $padre->id, 'telefono' => '987654321',
        ]);
        Padre::create([
            'user_id' => $julian->id,
            'ocupacion' => 'Comerciante', 'parentesco' => 'padre',
        ]);

        $cursos = [
            ['CUR001', 'Matemáticas I',         'Álgebra y Aritmética',         '3ro', 'A', $carlos->id],
            ['CUR002', 'Comunicación',          'Lectura y Redacción',          '3ro', 'A', $lucia->id],
            ['CUR003', 'Ciencia y Tecnología',  'Biología y Física',            '4to', 'B', $juan->id],
            ['CUR004', 'Historia del Perú',     'República y Contemporánea',    '5to', 'A', $ana->id],
            ['CUR005', 'Inglés',                'Nivel básico',                 '1ro', 'A', $sofia->id],
        ];

        foreach ($cursos as [$codigo, $nombre, $desc, $grado, $seccion, $docenteId]) {
            Curso::create([
                'codigo' => $codigo, 'nombre' => $nombre, 'descripcion' => $desc,
                'grado' => $grado, 'seccion' => $seccion, 'docente_id' => $docenteId,
                'periodo' => '2026-I', 'estado' => $codigo !== 'CUR005',
            ]);
        }

        foreach (['CUR001', 'CUR002'] as $cod) {
            $curso = Curso::where('codigo', $cod)->first();
            Matricula::create([
                'estudiante_id' => $maria->id,
                'curso_id' => $curso->id,
                'fecha_matricula' => Carbon::create(2026, 5, 1),
            ]);
        }

        // Vincular padre Julián con la estudiante María
        DB::table('padre_estudiante')->insert([
            'padre_id' => $julian->id,
            'estudiante_id' => $maria->id,
            'parentesco' => 'padre',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Tareas de muestra para que el docente Carlos tenga algo que calificar
        $matemCurso = Curso::where('codigo', 'CUR001')->first();
        $tareaMatem = Tarea::create([
            'curso_id' => $matemCurso->id,
            'tipo' => 'tarea',
            'titulo' => 'Práctica calificada 02 · Operaciones algebraicas',
            'descripcion' => 'Resolver del 1 al 12 del capítulo 3.',
            'fecha_limite' => Carbon::create(2026, 5, 15, 23, 59),
            'puntaje_maximo' => 20.00,
            'publicada' => true,
        ]);

        // Entrega de María (sin calificar todavía)
        EntregaTarea::create([
            'tarea_id' => $tareaMatem->id,
            'estudiante_id' => $maria->id,
            'contenido' => 'Adjunto resolución de los 12 ejercicios.',
            'fecha_entrega' => Carbon::create(2026, 5, 10, 22, 10),
            'estado' => 'entregada',
        ]);

        // Tarea ya calificada en Comunicación
        $comCurso = Curso::where('codigo', 'CUR002')->first();
        $tareaCom = Tarea::create([
            'curso_id' => $comCurso->id,
            'tipo' => 'evaluacion',
            'titulo' => 'Ensayo expositivo · Lectura asignada',
            'descripcion' => 'Mínimo 3 párrafos sobre el libro de la unidad.',
            'fecha_limite' => Carbon::create(2026, 5, 5, 23, 59),
            'puntaje_maximo' => 20.00,
            'publicada' => true,
        ]);

        $entregaCom = EntregaTarea::create([
            'tarea_id' => $tareaCom->id,
            'estudiante_id' => $maria->id,
            'contenido' => 'Ensayo entregado.',
            'fecha_entrega' => Carbon::create(2026, 5, 5, 21, 0),
            'estado' => 'entregada',
        ]);

        Calificacion::create([
            'entrega_id' => $entregaCom->id,
            'puntaje' => 17.00,
            'observacion' => 'Buena estructura argumentativa.',
            'docente_id' => $lucia->id,
            'fecha_registro' => Carbon::create(2026, 5, 7, 9, 30),
        ]);

        // Poblar todas las tablas de datos a un mínimo de 50 registros
        $this->call(Poblar50Seeder::class);

        // Garantizar que todos los cursos tengan unidades y contenidos
        $this->call(MaterialCursosSeeder::class);
    }
}
