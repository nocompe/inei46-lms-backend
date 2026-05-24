<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('asignaciones_docente', function (Blueprint $table) {
            $table->id('id_asignacion');
            $table->foreignId('id_docente')->constrained('users');
            $table->foreignId('id_curso')->constrained('cursos');
            $table->string('aula', 50)->nullable();
            $table->string('periodo', 20)->default('2026-I');
            $table->date('fecha_asignacion');
            $table->string('estado', 20)->default('activa');
            $table->timestamps();
            $table->unique(['id_docente', 'id_curso', 'periodo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asignaciones_docente');
    }
};
