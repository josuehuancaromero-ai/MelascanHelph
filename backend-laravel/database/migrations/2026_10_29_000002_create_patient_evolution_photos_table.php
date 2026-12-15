<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_evolution_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('pacientes')->restrictOnDelete();
            $table->foreignId('evaluation_id')->constrained('evaluaciones')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('file_path');
            $table->string('original_name', 255);
            $table->date('taken_at');
            $table->text('caption')->nullable();
            $table->timestamps();
            $table->index(['evaluation_id', 'taken_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_evolution_photos');
    }
};
