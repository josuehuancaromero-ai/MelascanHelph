<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('medical_license_number', 80)->nullable()->unique();
            $table->string('professional_specialty', 120)->nullable();
            $table->string('professional_phone', 30)->nullable();
            $table->string('professional_signature_path')->nullable();
        });

        Schema::table('consultas', function (Blueprint $table) {
            $table->string('diagnostico_secundario_cie10', 10)->nullable();
            $table->text('diagnostico_secundario_texto')->nullable();
        });

        Schema::create('doctor_absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason', 160)->nullable();
            $table->timestamps();
            $table->index(['doctor_id', 'starts_on', 'ends_on']);
        });

        Schema::create('medical_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('pacientes')->restrictOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained('consultas')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('category', 40);
            $table->string('original_name', 255);
            $table->string('file_path');
            $table->string('mime_type', 120);
            $table->timestamps();
            $table->index(['patient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_absences');
        Schema::dropIfExists('medical_attachments');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'medical_license_number',
                'professional_specialty',
                'professional_phone',
                'professional_signature_path',
            ]);
        });
        Schema::table('consultas', function (Blueprint $table) {
            $table->dropColumn(['diagnostico_secundario_cie10', 'diagnostico_secundario_texto']);
        });
    }
};
