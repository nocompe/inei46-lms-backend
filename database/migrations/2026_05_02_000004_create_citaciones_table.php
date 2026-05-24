<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('citaciones', function (Blueprint $table) {
            $table->id('id_citacion');
            $table->foreignId('id_padre')->constrained('users');
            $table->foreignId('id_docente')->constrained('users');
            $table->foreignId('id_estudiante')->nullable()->constrained('users');
            $table->string('motivo', 255);
            $table->date('fecha');
            $table->time('hora');
            $table->string('estado', 20)->default('programada');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citaciones');
    }
};
