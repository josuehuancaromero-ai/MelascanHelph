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
        Schema::create('perfils', function (Blueprint $col) {
            $col->id();
            $col->foreignId('user_id')->constrained()->onDelete('cascade'); // Conecta con el usuario
            $col->string('nombre_completo');
            $col->integer('edad');
            $col->string('donde_nacio');
            $col->string('ubicacion_actual');
            $col->string('plataforma');
            $col->string('color_cabello');
            $col->string('color_piel')->nullable();
            $col->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perfils');
    }
};
