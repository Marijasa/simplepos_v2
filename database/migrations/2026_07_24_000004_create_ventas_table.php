<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->decimal('total', 10, 2);
            $table->foreignId('id_tipo_pago')->constrained('tipos_pago');
            $table->string('nombre_cliente', 255);
            // RN-08: la fecha la asigna el servidor al registrar la venta.
            $table->timestamp('fecha_venta')->useCurrent();

            $table->index('fecha_venta');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};
