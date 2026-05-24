<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('respuestas_evaluacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarea_id')->constrained('tareas')->cascadeOnDelete();
            $table->foreignId('pregunta_id')->constrained('preguntas')->cascadeOnDelete();
            $table->foreignId('estudiante_id')->constrained('users');
            $table->text('respuesta');
            $table->boolean('correcta')->nullable();
            $table->decimal('puntaje_obtenido', 5, 2)->default(0);
            $table->timestamps();
            $table->unique(['pregunta_id', 'estudiante_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respuestas_evaluacion');
    }
};
