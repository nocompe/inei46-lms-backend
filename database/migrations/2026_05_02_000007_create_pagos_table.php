<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id('id_pago');
            $table->foreignId('id_matricula')->nullable()->constrained('matriculas');
            $table->foreignId('id_estudiante')->constrained('users');
            $table->string('concepto', 100);
            $table->decimal('monto', 10, 2);
            $table->date('fecha_pago')->nullable();
            $table->date('fecha_vencimiento');
            $table->string('metodo_pago', 50)->nullable();
            $table->string('estado', 20)->default('pendiente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
