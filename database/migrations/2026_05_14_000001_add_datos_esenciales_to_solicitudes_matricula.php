<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('solicitudes_matricula', function (Blueprint $table) {
            $table->string('direccion_estudiante', 250)->nullable()->after('estudiante_genero');
            $table->enum('nivel_educativo', ['inicial', 'primaria', 'secundaria'])->default('secundaria')->after('direccion_estudiante');
            $table->string('telefono_contacto', 20)->nullable()->after('nivel_educativo');
            $table->enum('condicion', ['nuevo_ingreso', 'traslado', 'reincorporacion'])->default('nuevo_ingreso')->after('telefono_contacto');
            $table->text('observaciones_padre')->nullable()->after('condicion');
            $table->string('codigo_matricula', 20)->nullable()->unique()->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_matricula', function (Blueprint $table) {
            $table->dropColumn([
                'direccion_estudiante', 'nivel_educativo', 'telefono_contacto',
                'condicion', 'observaciones_padre', 'codigo_matricula',
            ]);
        });
    }
};
