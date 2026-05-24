<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('preguntas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarea_id')->constrained('tareas')->cascadeOnDelete();
            $table->unsignedSmallInteger('numero');
            $table->text('enunciado');
            $table->enum('tipo', ['opcion_multiple', 'respuesta_corta', 'desarrollo'])->default('opcion_multiple');
            $table->json('opciones')->nullable();
            $table->string('respuesta_correcta', 500)->nullable();
            $table->decimal('puntaje', 5, 2)->default(1);
            $table->timestamps();
            $table->unique(['tarea_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preguntas');
    }
};
