<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tareas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->enum('tipo', ['tarea', 'evaluacion', 'examen'])->default('tarea');
            $table->string('titulo', 120);
            $table->string('descripcion', 500)->nullable();
            $table->dateTime('fecha_limite');
            $table->decimal('puntaje_maximo', 5, 2)->default(20.00);
            $table->boolean('publicada')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tareas');
    }
};
