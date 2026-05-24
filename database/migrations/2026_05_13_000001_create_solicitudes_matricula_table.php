<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('solicitudes_matricula', function (Blueprint $table) {
            $table->id();
            $table->foreignId('padre_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('estudiante_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('estudiante_dni', 8);
            $table->string('estudiante_nombres', 80);
            $table->string('estudiante_apellidos', 80);
            $table->date('estudiante_fecha_nacimiento')->nullable();
            $table->enum('estudiante_genero', ['M', 'F'])->nullable();
            $table->string('grado_solicitado', 8);
            $table->string('seccion_solicitada', 4)->nullable();
            $table->enum('parentesco', ['padre', 'madre', 'tutor', 'apoderado']);
            $table->string('anio_lectivo', 4)->default('2026');
            $table->enum('estado', ['pendiente', 'observada', 'aprobada', 'rechazada'])->default('pendiente');
            $table->text('motivo_rechazo')->nullable();
            $table->text('observaciones_admin')->nullable();
            $table->timestamp('fecha_solicitud')->useCurrent();
            $table->timestamp('fecha_revision')->nullable();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estado', 'fecha_solicitud']);
            $table->index('estudiante_dni');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_matricula');
    }
};
