<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venta_producto', function (Blueprint $table) {
            $table->id();
            // RN-13: al borrar la venta se eliminan sus líneas de detalle.
            $table->foreignId('id_venta')->constrained('ventas')->cascadeOnDelete();
            $table->foreignId('id_producto')->constrained('productos');
            $table->unsignedInteger('cantidad');
            // RN-11: precio vigente al momento de la venta (histórico).
            $table->decimal('precio', 10, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venta_producto');
    }
};
