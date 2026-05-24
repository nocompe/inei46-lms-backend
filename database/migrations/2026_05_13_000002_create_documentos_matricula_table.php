<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('documentos_matricula', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes_matricula')->cascadeOnDelete();
            $table->enum('tipo', [
                'dni_estudiante',
                'dni_padre',
                'acta_estudios',
                'partida_nacimiento',
                'foto_estudiante',
                'constancia_domicilio',
                'otros',
            ]);
            $table->string('nombre_original', 200);
            $table->string('archivo_url', 500);
            $table->unsignedInteger('tamano_kb')->default(0);
            $table->timestamp('fecha_subida')->useCurrent();
            $table->timestamps();

            $table->index(['solicitud_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_matricula');
    }
};
