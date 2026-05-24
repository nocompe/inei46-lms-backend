<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('calificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entrega_id')->constrained('entregas_tarea')->cascadeOnDelete();
            $table->decimal('puntaje', 5, 2);
            $table->text('observacion')->nullable();
            $table->foreignId('docente_id')->constrained('users');
            $table->timestamp('fecha_registro')->useCurrent();
            $table->timestamps();
            $table->unique('entrega_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificaciones');
    }
};
