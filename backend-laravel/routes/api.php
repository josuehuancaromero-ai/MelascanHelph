<?php

use App\Http\Controllers\Api\HospitalApiController;
use App\Http\Controllers\Api\V1\MedicalWorkflowController;
use App\Http\Controllers\Api\V1\MobileAdminApiController;
use App\Http\Controllers\Api\V1\MobileAuthFlowController;
use App\Http\Controllers\Api\V1\MobileDoctorApiController;
use App\Http\Controllers\Api\V1\MobilePatientApiController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/hospitales/cercanos', [HospitalApiController::class, 'obtenerCercanos']);

// Endpoints API REST para la Aplicación Móvil iOS (Xcode) protegidos con Bearer Token y Rate Limiting
Route::prefix('v1/mobile')->group(function () {
    // OAuth 2.0 Google + Código Rápido OTP + Recuperación de Contraseña (Paciente y Médico)
    Route::middleware('throttle:15,1')->group(function () {
        Route::get('/oauth/google/redirect', [MobileAuthFlowController::class, 'googleRedirect']);
        Route::get('/oauth/google/callback', [MobileAuthFlowController::class, 'googleCallback']);
        Route::post('/oauth/google/dev-complete', [MobileAuthFlowController::class, 'googleDevComplete']);

        Route::post('/auth/otp/send', [MobileAuthFlowController::class, 'sendLoginOtp']);
        Route::post('/auth/otp/verify', [MobileAuthFlowController::class, 'verifyLoginOtp']);
        Route::post('/auth/password/send-code', [MobileAuthFlowController::class, 'sendPasswordResetCode']);
        Route::post('/auth/password/reset', [MobileAuthFlowController::class, 'resetPasswordWithCode']);
        Route::post('/auth/biometric-login', [MobileAuthFlowController::class, 'biometricLogin']);
    });

    // Paciente App (Públicas con Rate Limiting)
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/register', [MobilePatientApiController::class, 'register']);
        Route::post('/login', [MobilePatientApiController::class, 'login']);
    });

    // Paciente App (Autenticadas con Bearer Token)
    Route::middleware('mobile.auth:patient')->group(function () {
        Route::post('/auth/biometric-enroll', [MobileAuthFlowController::class, 'enrollBiometric']);
        Route::post('/logout', [MobilePatientApiController::class, 'logout']);
        Route::get('/me', [MobilePatientApiController::class, 'me']);
        Route::post('/profile', [MobilePatientApiController::class, 'saveProfile']);
        Route::get('/evaluations', [MobilePatientApiController::class, 'evaluations']);
        Route::post('/evaluations', [MobilePatientApiController::class, 'storeEvaluation']);
        Route::get('/seguimiento/pdf', [MobilePatientApiController::class, 'seguimientoPdf']);
        Route::post('/evolution-photos', [MobilePatientApiController::class, 'storeEvolutionPhoto']);
        Route::get('/doctors', [MobilePatientApiController::class, 'doctors']);
        Route::get('/appointments', [MobilePatientApiController::class, 'appointments']);
        Route::post('/appointments', [MobilePatientApiController::class, 'storeAppointment']);
    });

    // Médico / Especialista App
    Route::prefix('doctor')->group(function () {
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('/login', [MobileDoctorApiController::class, 'login']);
            Route::post('/register', [MobileDoctorApiController::class, 'register']);
        });

        Route::get('/application-status', [MobileDoctorApiController::class, 'applicationStatus'])
            ->middleware('throttle:60,1');

        Route::middleware('mobile.auth:doctor')->group(function () {
            Route::post('/auth/biometric-enroll', [MobileAuthFlowController::class, 'enrollBiometric']);
            Route::post('/logout', [MobileDoctorApiController::class, 'logout']);
            Route::get('/me', [MobileDoctorApiController::class, 'me']);
            Route::get('/dashboard', [MobileDoctorApiController::class, 'dashboard']);
            Route::post('/appointments/{id}/call', [MobileDoctorApiController::class, 'callPatient'])->whereNumber('id');
            Route::put('/appointments/{id}/triage', [MobileDoctorApiController::class, 'updateTriage'])->whereNumber('id');
            Route::put('/appointments/{id}/consultation', [MobileDoctorApiController::class, 'saveConsultation'])->whereNumber('id');
            Route::post('/appointments/{id}/prescriptions', [MobileDoctorApiController::class, 'storePrescription'])->whereNumber('id');
            Route::post('/appointments/{id}/orders', [MobileDoctorApiController::class, 'storeOrder'])->whereNumber('id');
            Route::post('/appointments/{id}/certificate', [MobileDoctorApiController::class, 'storeCertificate'])->whereNumber('id');
            Route::get('/documents/{type}/{id}/pdf', [MobileDoctorApiController::class, 'documentPdf'])->whereNumber('id');
            Route::get('/patients', [MobileDoctorApiController::class, 'patients']);
            Route::get('/patients/{patientId}/history', [MobileDoctorApiController::class, 'patientHistory'])->whereNumber('patientId');
            Route::post('/patients/{patientId}/attachments', [MobileDoctorApiController::class, 'storeAttachment'])->whereNumber('patientId');
            Route::get('/schedules', [MobileDoctorApiController::class, 'schedules']);
            Route::post('/schedules', [MobileDoctorApiController::class, 'storeSchedule']);
            Route::delete('/schedules/{scheduleId}', [MobileDoctorApiController::class, 'deactivateSchedule'])->whereNumber('scheduleId');
            Route::post('/absences', [MobileDoctorApiController::class, 'storeAbsence']);
            Route::get('/reports', [MobileDoctorApiController::class, 'reports']);
            Route::post('/profile', [MobileDoctorApiController::class, 'updateProfile']);
        });
    });

    // Administrador App (Verificación y Autorización de Especialistas)
    Route::prefix('admin')->group(function () {
        Route::post('/login', [MobileAdminApiController::class, 'login'])->middleware('throttle:10,1');

        Route::middleware('mobile.auth:admin')->group(function () {
            Route::post('/logout', [MobileAdminApiController::class, 'logout']);
            Route::get('/overview', [MobileAdminApiController::class, 'overview']);
            Route::post('/doctors/{id}/approve', [MobileAdminApiController::class, 'approveDoctor'])->whereNumber('id');
            Route::post('/doctors/{id}/reject', [MobileAdminApiController::class, 'rejectDoctor'])->whereNumber('id');
            Route::post('/doctors/{id}/pending', [MobileAdminApiController::class, 'setPendingDoctor'])->whereNumber('id');
        });
    });
});

Route::middleware(['web', 'auth:web'])->prefix('v1/medical')->name('medical.')->group(function () {
    Route::middleware('medical.role:patient,reception,nurse,doctor,admin')->group(function () {
        Route::get('/specialties', [MedicalWorkflowController::class, 'specialties']);
        Route::get('/doctors', [MedicalWorkflowController::class, 'doctors']);
        Route::get('/availability', [MedicalWorkflowController::class, 'availability']);
    });

    Route::middleware('medical.role:patient,reception,admin')->group(function () {
        Route::post('/appointments', [MedicalWorkflowController::class, 'storeAppointment'])->name('appointment.store');
    });

    Route::middleware('medical.role:patient,reception,nurse,doctor,admin')->group(function () {
        Route::get('/appointments', [MedicalWorkflowController::class, 'appointments']);
        Route::get('/appointments/{id}', [MedicalWorkflowController::class, 'showAppointment'])
            ->whereNumber('id');
        Route::post('/appointments/{id}/cancel', [MedicalWorkflowController::class, 'cancelAppointment'])
            ->whereNumber('id')->name('appointment.cancel');
        Route::get('/documents/{type}/{id}/pdf', [MedicalWorkflowController::class, 'documentPdf'])
            ->whereNumber('id')->name('document.pdf');
    });

    Route::middleware('medical.role:patient')->group(function () {
        Route::get('/patient/reminders', [MedicalWorkflowController::class, 'patientReminders']);
        Route::post('/patient/treatment-checkins', [MedicalWorkflowController::class, 'storeTreatmentCheckin']);
    });

    Route::middleware('medical.role:reception,admin')->post('/appointments/{id}/check-in', [MedicalWorkflowController::class, 'checkIn'])
        ->whereNumber('id')->name('check-in');

    Route::middleware('medical.role:nurse,admin')->group(function () {
        Route::post('/appointments/{id}/triage/start', [MedicalWorkflowController::class, 'startTriage'])->whereNumber('id');
        Route::post('/appointments/{id}/triage/complete', [MedicalWorkflowController::class, 'completeTriage'])->whereNumber('id')->name('triage.complete');
    });
    Route::middleware('medical.role:nurse,doctor,admin')->put('/appointments/{id}/triage', [MedicalWorkflowController::class, 'updateTriage'])
        ->whereNumber('id');

    Route::middleware('medical.role:doctor,admin')->group(function () {
        Route::get('/doctor/dashboard', [MedicalWorkflowController::class, 'doctorDashboard']);
        Route::get('/doctor/queue', [MedicalWorkflowController::class, 'doctorQueue']);
        Route::get('/doctor/patients', [MedicalWorkflowController::class, 'searchPatients']);
        Route::get('/doctor/patients/{patientId}/history', [MedicalWorkflowController::class, 'patientHistory'])->whereNumber('patientId');
        Route::get('/doctor/evaluations/{evaluationId}/image', [MedicalWorkflowController::class, 'evaluationImage'])
            ->whereNumber('evaluationId')->name('evaluation.image');
        Route::post('/doctor/patients/{patientId}/attachments', [MedicalWorkflowController::class, 'storePatientAttachment'])->whereNumber('patientId');
        Route::get('/doctor/attachments/{attachmentId}', [MedicalWorkflowController::class, 'downloadPatientAttachment'])
            ->whereNumber('attachmentId')->name('attachment.download');
        Route::get('/doctor/calendar', [MedicalWorkflowController::class, 'doctorCalendar']);
        Route::get('/doctor/calendar/validity', [MedicalWorkflowController::class, 'doctorCalendarValidity']);
        Route::get('/doctor/schedules', [MedicalWorkflowController::class, 'doctorSchedules']);
        Route::delete('/doctor/schedules/{scheduleId}', [MedicalWorkflowController::class, 'deactivateSchedule'])->whereNumber('scheduleId');
        Route::get('/doctor/absences', [MedicalWorkflowController::class, 'doctorAbsences']);
        Route::post('/doctor/absences', [MedicalWorkflowController::class, 'storeDoctorAbsence']);
        Route::get('/doctor/reports', [MedicalWorkflowController::class, 'doctorReports']);
        Route::post('/doctor/profile', [MedicalWorkflowController::class, 'updateProfessionalProfile']);
        Route::get('/doctor/documents/{type}/{id}/pdf', [MedicalWorkflowController::class, 'documentPdf'])
            ->whereNumber('id')->name('doctor.document.pdf');
        Route::post('/appointments/{id}/call', [MedicalWorkflowController::class, 'callPatient'])->whereNumber('id')->name('patient.call');
        Route::get('/appointments/{id}/clinical-summary', [MedicalWorkflowController::class, 'clinicalSummary'])->whereNumber('id');
        Route::put('/appointments/{id}/consultation', [MedicalWorkflowController::class, 'saveConsultation'])->whereNumber('id');
        Route::post('/appointments/{id}/prescriptions', [MedicalWorkflowController::class, 'storePrescription'])->whereNumber('id');
        Route::post('/appointments/{id}/orders', [MedicalWorkflowController::class, 'storeOrder'])->whereNumber('id');
        Route::post('/appointments/{id}/certificate', [MedicalWorkflowController::class, 'storeCertificate'])->whereNumber('id');
        Route::post('/appointments/{id}/complete', [MedicalWorkflowController::class, 'completeConsultation'])->whereNumber('id')->name('consultation.complete');
    });

    Route::middleware('medical.role:doctor,admin')->post('/schedules', [MedicalWorkflowController::class, 'storeSchedule']);
});
