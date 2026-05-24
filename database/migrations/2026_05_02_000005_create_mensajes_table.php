<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mensajes', function (Blueprint $table) {
            $table->id('id_mensaje');
            $table->foreignId('id_usuario_emisor')->constrained('users');
            $table->string('asunto', 150);
            $table->text('contenido');
            $table->dateTime('fecha_envio');
            $table->string('estado', 20)->default('enviado');
            $table->timestamps();
        });

        Schema::create('mensaje_destinatario', function (Blueprint $table) {
            $table->id('id_mensaje_destinatario');
            $table->foreignId('id_mensaje')->constrained('mensajes', 'id_mensaje')->cascadeOnDelete();
            $table->foreignId('id_usuario_destinatario')->constrained('users');
            $table->boolean('leido')->default(false);
            $table->dateTime('fecha_lectura')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensaje_destinatario');
        Schema::dropIfExists('mensajes');
    }
};
