<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->string('referencia', 50)->nullable()->unique()->after('estado');
            $table->string('gateway', 30)->nullable()->after('referencia');
            $table->string('transaction_id', 100)->nullable()->after('gateway');
            $table->string('moneda', 3)->default('PEN')->after('transaction_id');
            $table->json('gateway_response')->nullable()->after('moneda');
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropColumn(['referencia', 'gateway', 'transaction_id', 'moneda', 'gateway_response']);
        });
    }
};
