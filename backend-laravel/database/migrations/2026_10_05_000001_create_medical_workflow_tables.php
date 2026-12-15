<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 24)->default('patient')->index();
        });

        Schema::create('pacientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('tipo_documento', 20);
            $table->string('numero_documento', 40)->unique();
            $table->string('nombres', 120);
            $table->string('apellidos', 120);
            $table->date('fecha_nacimiento')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('alergias')->nullable();
            $table->text('antecedentes_relevantes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('horarios_medicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medico_id')->constrained('users')->restrictOnDelete();
            $table->string('especialidad', 120);
            $table->unsignedTinyInteger('dia_semana');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->unsignedSmallInteger('duracion_minutos')->default(30);
            $table->date('vigente_desde');
            $table->date('vigente_hasta')->nullable();
            $table->string('sede', 120)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['medico_id', 'dia_semana', 'vigente_desde', 'activo']);
        });

        Schema::create('citas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained('pacientes')->restrictOnDelete();
            $table->foreignId('medico_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('horario_medico_id')->nullable()->constrained('horarios_medicos')->restrictOnDelete();
            $table->string('especialidad', 120);
            $table->timestamp('inicio_at');
            $table->timestamp('fin_at');
            $table->string('estado', 24)->default('Pendiente');
            $table->timestamp('check_in_at')->nullable();
            $table->text('motivo_consulta')->nullable();
            $table->foreignId('creada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
            $table->index(['medico_id', 'estado', 'inicio_at']);
            $table->index(['paciente_id', 'inicio_at']);
        });

        Schema::create('triajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cita_id')->unique()->constrained('citas')->restrictOnDelete();
            $table->foreignId('enfermero_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('modificado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('peso_kg', 5, 2)->nullable();
            $table->decimal('altura_cm', 5, 2)->nullable();
            $table->decimal('temperatura_c', 4, 1)->nullable();
            $table->unsignedSmallInteger('presion_sistolica')->nullable();
            $table->unsignedSmallInteger('presion_diastolica')->nullable();
            $table->unsignedSmallInteger('frecuencia_cardiaca')->nullable();
            $table->unsignedSmallInteger('frecuencia_respiratoria')->nullable();
            $table->decimal('saturacion_oxigeno', 4, 1)->nullable();
            $table->unsignedTinyInteger('dolor_escala')->nullable();
            $table->text('notas')->nullable();
            $table->timestamp('iniciado_at');
            $table->timestamp('finalizado_at')->nullable();
            $table->timestamps();
        });

        Schema::create('consultas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cita_id')->unique()->constrained('citas')->restrictOnDelete();
            $table->foreignId('medico_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('triaje_id')->nullable()->constrained('triajes')->restrictOnDelete();
            $table->text('motivo')->nullable();
            $table->text('historia_enfermedad')->nullable();
            $table->text('evaluacion');
            $table->string('diagnostico_cie10', 10)->nullable();
            $table->text('diagnostico_texto');
            $table->text('plan')->nullable();
            $table->text('seguimiento')->nullable();
            $table->timestamp('iniciada_at');
            $table->timestamp('finalizada_at')->nullable();
            $table->timestamps();
        });

        Schema::create('recetas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consulta_id')->constrained('consultas')->restrictOnDelete();
            $table->foreignId('prescriptor_id')->constrained('users')->restrictOnDelete();
            $table->string('estado', 20)->default('Emitida');
            $table->text('indicaciones')->nullable();
            $table->timestamp('emitida_at');
            $table->timestamps();
        });

        Schema::create('receta_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receta_id')->constrained('recetas')->restrictOnDelete();
            $table->string('medicamento', 180);
            $table->string('concentracion', 100)->nullable();
            $table->string('forma_farmaceutica', 80)->nullable();
            $table->string('dosis', 120);
            $table->string('via', 50)->nullable();
            $table->string('frecuencia', 120);
            $table->string('duracion', 100);
            $table->string('cantidad', 80)->nullable();
            $table->text('instrucciones')->nullable();
            $table->timestamps();
        });

        Schema::create('ordenes_laboratorio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consulta_id')->constrained('consultas')->restrictOnDelete();
            $table->foreignId('medico_id')->constrained('users')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->string('estado', 20)->default('Emitida');
            $table->text('indicacion_clinica')->nullable();
            $table->timestamp('emitida_at');
            $table->timestamps();
        });

        Schema::create('orden_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes_laboratorio')->restrictOnDelete();
            $table->string('codigo', 50)->nullable();
            $table->string('nombre', 180);
            $table->text('indicaciones')->nullable();
            $table->timestamps();
        });

        Schema::create('certificados_medicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consulta_id')->unique()->constrained('consultas')->restrictOnDelete();
            $table->foreignId('medico_id')->constrained('users')->restrictOnDelete();
            $table->string('tipo', 40);
            $table->date('desde');
            $table->date('hasta')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('numero', 40)->unique();
            $table->timestamp('emitido_at');
            $table->timestamps();
        });

        Schema::create('historial_estados_cita', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cita_id')->constrained('citas')->restrictOnDelete();
            $table->string('estado_anterior', 24)->nullable();
            $table->string('estado_nuevo', 24);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ocurrido_at');
            $table->text('nota')->nullable();
            $table->index(['cita_id', 'ocurrido_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_estados_cita');
        Schema::dropIfExists('certificados_medicos');
        Schema::dropIfExists('orden_items');
        Schema::dropIfExists('ordenes_laboratorio');
        Schema::dropIfExists('receta_items');
        Schema::dropIfExists('recetas');
        Schema::dropIfExists('consultas');
        Schema::dropIfExists('triajes');
        Schema::dropIfExists('citas');
        Schema::dropIfExists('horarios_medicos');
        Schema::dropIfExists('pacientes');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
