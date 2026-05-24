<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('observaciones', function (Blueprint $table) {
            $table->id('id_observacion');
            $table->foreignId('id_estudiante')->constrained('users');
            $table->foreignId('id_docente')->constrained('users');
            $table->text('descripcion');
            $table->date('fecha');
            $table->string('tipo', 50)->default('academica');
            $table->string('prioridad', 20)->default('media');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observaciones');
    }
};
