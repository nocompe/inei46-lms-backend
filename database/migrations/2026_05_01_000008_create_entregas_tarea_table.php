<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('entregas_tarea', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarea_id')->constrained('tareas')->cascadeOnDelete();
            $table->foreignId('estudiante_id')->constrained('users');
            $table->text('contenido')->nullable();
            $table->string('archivo_url', 255)->nullable();
            $table->timestamp('fecha_entrega')->useCurrent();
            $table->enum('estado', ['entregada', 'atrasada'])->default('entregada');
            $table->timestamps();
            $table->unique(['tarea_id', 'estudiante_id']);
            $table->index('estudiante_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entregas_tarea');
    }
};
