<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluaciones', function (Blueprint $table) {
            $table->string('imagen_facial_path')->nullable()->after('nivel_riesgo');
            $table->string('ia2_status')->default('no_aplica')->after('imagen_facial_path');
            $table->json('ia2_resultado')->nullable()->after('ia2_status');
            $table->text('ia2_error')->nullable()->after('ia2_resultado');
            $table->timestamp('ia2_procesado_en')->nullable()->after('ia2_error');
        });
    }

    public function down(): void
    {
        Schema::table('evaluaciones', function (Blueprint $table) {
            $table->dropColumn([
                'imagen_facial_path',
                'ia2_status',
                'ia2_resultado',
                'ia2_error',
                'ia2_procesado_en',
            ]);
        });
    }
};