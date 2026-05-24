<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id('id_notificacion');
            $table->string('titulo', 150);
            $table->text('mensaje');
            $table->string('tipo', 50)->default('general');
            $table->dateTime('fecha_envio');
            $table->timestamps();
        });

        Schema::create('notificacion_usuario', function (Blueprint $table) {
            $table->id('id_notificacion_usuario');
            $table->foreignId('id_notificacion')->constrained('notificaciones', 'id_notificacion')->cascadeOnDelete();
            $table->foreignId('id_usuario')->constrained('users');
            $table->boolean('leido')->default(false);
            $table->dateTime('fecha_lectura')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacion_usuario');
        Schema::dropIfExists('notificaciones');
    }
};
