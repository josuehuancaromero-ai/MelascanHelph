<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('evaluaciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_paciente')->nullable();
            // Criterios de la regla ABCDE (usaremos enteros: 0 para No, 1 para Si)
            $table->integer('asimetria')->default(0);
            $table->integer('bordes')->default(0);
            $table->integer('color')->default(0);
            $table->integer('diametro')->default(0);
            $table->integer('evolucion')->default(0);
            // Resultados
            $table->integer('puntaje_total')->default(0);
            $table->string('nivel_riesgo')->nullable(); 
            $table->timestamps();
    });
  }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluacions');
    }
};
