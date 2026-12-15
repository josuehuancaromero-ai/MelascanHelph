<?php

use App\Http\Controllers\Admin\DoctorVerificationController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\SpecialistLoginController;
use App\Http\Controllers\Auth\SpecialistRegistrationController; // Importante añadir esta línea
use App\Http\Controllers\DondeEstoyController;
use App\Http\Controllers\EvaluacionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PacienteCitaController;
use App\Http\Controllers\PatientEvolutionPhotoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\SeguimientoController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// 1. Las rutas de autenticación (Login, Register, etc.)
Auth::routes();
Route::middleware('guest')->group(function () {
    Route::get('/especialista/login', [SpecialistLoginController::class, 'create'])->name('specialist.login');
    Route::post('/especialista/login', [SpecialistLoginController::class, 'store'])->name('specialist.login.store');
    Route::get('/especialista/registro', [SpecialistRegistrationController::class, 'create'])->name('specialist.register');
    Route::post('/especialista/registro', [SpecialistRegistrationController::class, 'store'])->name('specialist.register.store');
});
Route::get('/secure-portal/admin-access-99', [AdminLoginController::class, 'create'])
    ->name('admin.secure.login');
Route::post('/secure-portal/admin-access-99', [AdminLoginController::class, 'store'])
    ->name('admin.secure.login.store');
Route::prefix('secure-portal/admin-dashboard')
    ->name('admin.secure.')
    ->middleware('admin.secure')
    ->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');
        Route::get('/doctors/pending', [DoctorVerificationController::class, 'index'])->name('doctors.pending');
        Route::post('/doctors/{id}/approve', [DoctorVerificationController::class, 'approve'])
            ->whereNumber('id')
            ->name('doctors.approve');
        Route::post('/doctors/{id}/reject', [DoctorVerificationController::class, 'reject'])
            ->whereNumber('id')
            ->name('doctors.reject');
    });
// Si alguien entra a la raíz limpia, redirigirlo automáticamente al login
Route::get('/', function () {
    return redirect()->route('login');
});
Route::view('/privacidad', 'legal.privacy')->name('privacy');
// 2. Rutas protegidas: Solo usuarios logueados pueden entrar aquí
Route::middleware(['auth', 'medical.role:patient'])->group(function () {

    // 1. Formulario Rojo Intermedio
    Route::get('/completar-perfil', [PerfilController::class, 'create'])->name('perfil.create');
    Route::post('/guardar-perfil', [PerfilController::class, 'store'])->name('perfil.store');

    // 2. Interfaz Principal (Dashboard)
    Route::get('/dashboard', function () {
        return view('dashboard'); // Página de bienvenida
    })->name('dashboard');

    Route::redirect('/dashboard/medical', '/dashboard/citas')->name('medical.dashboard');
    Route::get('/dashboard/citas', [PacienteCitaController::class, 'index'])->name('patient.appointments');

    // 3. Apartado Diagnóstico Melascan (Formulario Azul metido dentro del menú)
    Route::get('/dashboard/diagnose', [EvaluacionController::class, 'index'])->name('formulario');
    Route::post('/evaluar', [EvaluacionController::class, 'store'])->name('evaluacion.store');
    Route::get('/dashboard/resultados', [EvaluacionController::class, 'result'])->name('evaluacion.result');
    // Perfil del usuario: vista de datos (solo lectura elegante)
    Route::get('/dashboard/perfil', [PerfilController::class, 'show'])->name('perfil.show');

    // Seguimiento: historial cronológico de evaluaciones
    Route::get('/dashboard/seguimiento', [SeguimientoController::class, 'index'])->name('seguimiento');
    Route::get('/dashboard/seguimiento/pdf', [SeguimientoController::class, 'pdf'])->name('seguimiento.pdf');
    Route::post('/dashboard/seguimiento/fotos', [PatientEvolutionPhotoController::class, 'store'])
        ->name('seguimiento.photos.store');

    // Módulo de geolocalización: ¿Dónde estoy?
    Route::get('/dashboard/donde-estoy', [DondeEstoyController::class, 'index'])->name('donde.estoy');

});

Route::middleware(['auth', 'medical.role:patient,doctor'])
    ->get('/clinical/evolution-photos/{photo}/image', [PatientEvolutionPhotoController::class, 'image'])
    ->whereNumber('photo')
    ->name('medical.evolution-photo.image');
Route::middleware(['auth', 'medical.role:patient,doctor'])
    ->get('/clinical/evaluations/{evaluation}/image', [PatientEvolutionPhotoController::class, 'evaluationImage'])
    ->whereNumber('evaluation')
    ->name('medical.evaluation.image.private');

Route::middleware(['auth', 'medical.role:doctor'])->prefix('especialista')->name('specialist.')->group(function () {
    Route::view('/', 'specialist.index')->name('dashboard');
});

// 3. Ruta automática después del login
Route::get('/home', [HomeController::class, 'index'])->name('home');
