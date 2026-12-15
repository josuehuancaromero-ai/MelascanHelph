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
        Schema::table('evaluaciones', function (Blueprint $table) {
            if (!Schema::hasColumn('evaluaciones', 'sintomas_alarma')) {
                $table->integer('sintomas_alarma')->default(0)->after('evolucion');
            }
            if (!Schema::hasColumn('evaluaciones', 'antecedentes_familiares')) {
                $table->integer('antecedentes_familiares')->default(0)->after('sintomas_alarma');
            }
            if (!Schema::hasColumn('evaluaciones', 'ubicacion_anatomica')) {
                $table->string('ubicacion_anatomica')->nullable()->after('antecedentes_familiares');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluaciones', function (Blueprint $table) {
            if (Schema::hasColumn('evaluaciones', 'sintomas_alarma')) {
                $table->dropColumn('sintomas_alarma');
            }
            if (Schema::hasColumn('evaluaciones', 'antecedentes_familiares')) {
                $table->dropColumn('antecedentes_familiares');
            }
            if (Schema::hasColumn('evaluaciones', 'ubicacion_anatomica')) {
                $table->dropColumn('ubicacion_anatomica');
            }
        });
    }
};
