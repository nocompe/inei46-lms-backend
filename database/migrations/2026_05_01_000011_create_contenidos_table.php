<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('contenidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidad_id')->constrained('unidades')->cascadeOnDelete();
            $table->string('titulo', 160);
            $table->enum('tipo', ['texto', 'video', 'presentacion', 'ejercicio', 'pdf', 'cuestionario', 'enlace'])
                ->default('texto');
            $table->text('descripcion')->nullable();
            $table->string('url', 500)->nullable();
            $table->unsignedSmallInteger('recursos')->default(1);
            $table->foreignId('subido_por')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contenidos');
    }
};
