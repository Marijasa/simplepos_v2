<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_producto', function (Blueprint $table) {
            $table->id();
            // v1 usaba VARCHAR(10), insuficiente para "Comida Salada" (13 caracteres).
            $table->string('nombre', 50);
            $table->string('color', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_producto');
    }
};
