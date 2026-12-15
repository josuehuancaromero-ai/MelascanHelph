<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'MELASCAN') }} - Registro</title>
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body style="margin: 0; padding: 0; background: linear-gradient(135deg, #fff5f6 0%, #f8d7da 100%); overflow: hidden; height: 100vh;">
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html, body {
        font-family: 'Nunito', sans-serif;
        height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #fff5f6 0%, #f8d7da 100%);
        position: relative;
        overflow: hidden;
        scroll-behavior: smooth;
    }

    .register-container {
        position: relative;
        z-index: 5;
        width: 100%;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .register-container::before {
        content: '';
        position: absolute;
        width: 300px;
        height: 300px;
        background: rgba(217, 83, 79, 0.12);
        border-radius: 50%;
        top: -50px;
        right: -50px;
        z-index: 1;
    }

    .register-container::after {
        content: '';
        position: absolute;
        width: 250px;
        height: 250px;
        background: rgba(201, 48, 44, 0.1);
        border-radius: 50%;
        bottom: -80px;
        left: -80px;
        z-index: 1;
    }

    .register-wrapper {
        width: 100%;
        max-width: 480px;
        position: relative;
        z-index: 10;
        padding: 20px;
        animation: fadeInDown 0.6s ease-out;
    }

    @keyframes fadeInDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .register-card {
        background: white;
        border-radius: 24px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, 0.8);
    }

    .register-header {
        padding: 40px 30px 30px;
        text-align: center;
        background: linear-gradient(135deg, #c9302c 0%, #d9534f 100%);
        position: relative;
    }

    .register-header::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 20px;
        background: white;
        border-radius: 50% 50% 0 0;
    }

    .melascan-logo {
        font-size: 32px;
        font-weight: 800;
        color: white;
        margin: 0;
        letter-spacing: -0.5px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }

    .logo-icon {
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.3);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
    }

    .melascan-tagline {
        font-size: 13px;
        color: rgba(255, 255, 255, 0.85);
        margin-top: 6px;
        font-weight: 500;
        letter-spacing: 0.3px;
    }

    .register-form {
        padding: 40px 30px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group:last-child {
        margin-bottom: 0;
    }

    .input-wrapper {
        position: relative;
        display: flex;
        align-items: center;
    }

    .input-icon {
        position: absolute;
        left: 16px;
        color: #9ca3af;
        font-size: 18px;
        pointer-events: none;
    }

    .form-control {
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        padding: 12px 12px 12px 45px;
        font-size: 15px;
        transition: all 0.3s ease;
        background: #f9fafb;
        width: 100%;
    }

    .form-control:focus {
        border-color: #d9534f;
        background: white;
        box-shadow: 0 0 0 3px rgba(217, 83, 79, 0.15);
        outline: none;
    }

    .form-control::placeholder {
        color: #d1d5db;
    }

    .form-control.is-invalid {
        border-color: #ef4444;
        background: #fef2f2;
    }

    .form-control.is-invalid:focus {
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
    }

    .invalid-feedback {
        font-size: 13px;
        color: #ef4444;
        margin-top: 6px;
        display: block;
    }

    .register-button {
        width: 100%;
        padding: 13px;
        border: none;
        border-radius: 12px;
        background: linear-gradient(135deg, #c9302c 0%, #d9534f 100%);
        color: white;
        font-weight: 600;
        font-size: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(217, 83, 79, 0.3);
        margin-top: 8px;
    }

    .register-button:hover {
        background: linear-gradient(135deg, #d9534f 0%, #c9302c 100%);
        box-shadow: 0 6px 20px rgba(217, 83, 79, 0.4);
        transform: translateY(-2px);
    }

    .register-button:active {
        transform: translateY(0);
    }

    .register-button:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .login-section {
        padding: 0 30px 30px;
        text-align: center;
        border-top: 1px solid #f3f4f6;
        font-size: 14px;
        color: #6b7280;
    }

    .login-link {
        color: #3b82f6;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.2s ease;
    }

    .login-link:hover {
        color: #1e40af;
    }

    @media (max-width: 768px) {
        .register-wrapper {
            padding: 15px;
            max-width: 100%;
        }

        .register-header {
            padding: 35px 25px 25px;
        }

        .melascan-logo {
            font-size: 28px;
        }

        .logo-icon {
            width: 35px;
            height: 35px;
            font-size: 18px;
        }

        .register-form {
            padding: 35px 25px;
        }

        .register-button,
        .form-control {
            font-size: 16px;
        }
    }

    @media (min-width: 1200px) {
        .register-wrapper {
            max-width: 510px;
        }
    }
</style>

<div class="register-container d-flex align-items-center justify-content-center min-vh-100">
    <div class="register-wrapper">
        <div class="register-card">
            <div class="register-header">
                <div class="melascan-logo">
                    <div class="logo-icon"></div>
                    MELASCAN
                </div>
                <p class="melascan-tagline">Sistema de Triaje IA</p>
            </div>

            <div class="register-form">
                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <!-- Name Input -->
                    <div class="form-group">
                        <div class="input-wrapper">
                            <i class="input-icon"></i>
                            <input
                                id="name"
                                type="text"
                                class="form-control @error('name') is-invalid @enderror"
                                name="name"
                                value="{{ old('name') }}"
                                placeholder="Nombre completo"
                                required
                                autocomplete="name"
                                autofocus
                            >
                        </div>
                        @error('name')
                            <span class="invalid-feedback">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <!-- Email Input -->
                    <div class="form-group">
                        <div class="input-wrapper">
                            <i class="input-icon"></i>
                            <input
                                id="email"
                                type="email"
                                class="form-control @error('email') is-invalid @enderror"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="Correo electrónico"
                                required
                                autocomplete="email"
                            >
                        </div>
                        @error('email')
                            <span class="invalid-feedback">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <!-- Password Input -->
                    <div class="form-group">
                        <div class="input-wrapper">
                            <i class="input-icon"></i>
                            <input
                                id="password"
                                type="password"
                                class="form-control @error('password') is-invalid @enderror"
                                name="password"
                                placeholder="Contraseña"
                                required
                                autocomplete="new-password"
                            >
                        </div>
                        @error('password')
                            <span class="invalid-feedback">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <!-- Confirm Password Input -->
                    <div class="form-group">
                        <div class="input-wrapper">
                            <i class="input-icon">✔️</i>
                            <input
                                id="password-confirm"
                                type="password"
                                class="form-control"
                                name="password_confirmation"
                                placeholder="Confirmar contraseña"
                                required
                                autocomplete="new-password"
                            >
                        </div>
                    </div>

                    <!-- Register Button -->
                    <button type="submit" class="register-button">
                        Crear cuenta
                    </button>
                </form>
            </div>

            <!-- Login Section -->
            @if (Route::has('login'))
                <div class="login-section">
                    ¿Ya tienes cuenta? <a href="{{ route('login') }}" class="login-link">Inicia sesión aquí</a>
                </div>
            @endif
        </div>
    </div>
</div>
</body>
</html>