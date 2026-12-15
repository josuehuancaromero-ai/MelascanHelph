<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('clinic_address')->nullable();
            $table->string('clinic_city', 120)->nullable()->index();
            $table->decimal('clinic_latitude', 10, 7)->nullable();
            $table->decimal('clinic_longitude', 10, 7)->nullable();
            $table->string('consultation_mode', 20)->default('presencial')->index();
        });

        Schema::table('consultas', function (Blueprint $table) {
            $table->string('treatment_name', 180)->nullable();
            $table->text('treatment_instructions')->nullable();
            $table->date('treatment_starts_on')->nullable();
            $table->date('treatment_ends_on')->nullable();
            $table->boolean('routine_am')->default(false);
            $table->boolean('routine_pm')->default(false);
            $table->date('follow_up_on')->nullable()->index();
        });

        Schema::create('treatment_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consulta_id')->constrained('consultas')->cascadeOnDelete();
            $table->foreignId('patient_user_id')->constrained('users')->cascadeOnDelete();
            $table->date('checkin_date');
            $table->string('period', 2);
            $table->timestamp('checked_in_at');
            $table->timestamps();
            $table->unique(['consulta_id', 'checkin_date', 'period']);
            $table->index(['patient_user_id', 'checkin_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_checkins');

        Schema::table('consultas', function (Blueprint $table) {
            $table->dropIndex(['follow_up_on']);
            $table->dropColumn([
                'treatment_name',
                'treatment_instructions',
                'treatment_starts_on',
                'treatment_ends_on',
                'routine_am',
                'routine_pm',
                'follow_up_on',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['clinic_city']);
            $table->dropIndex(['consultation_mode']);
            $table->dropColumn([
                'clinic_address',
                'clinic_city',
                'clinic_latitude',
                'clinic_longitude',
                'consultation_mode',
            ]);
        });
    }
};
