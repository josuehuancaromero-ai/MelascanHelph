# Melascan Health

Ecosistema integral de dermatología preventiva (regla clínica **ABCDE** + fototipos de Fitzpatrick), visión artificial (**MobileNetV2**) y gestión clínica multiplataforma para Cochabamba, Bolivia.

## Estructura del Repositorio

| Carpeta | Descripción | Tecnología |
| :--- | :--- | :--- |
| `backend-laravel/` | API REST (`/api/v1/mobile/*`), portal web, colas, PDFs (`DomPDF`) y tests (`PHPUnit`) | Laravel 12 · PHP 8.2+ · SQLite |
| `ios-paciente/` | App móvil del Paciente (ABCDE, evolución, citas, mapa de hospitales, Google OAuth, OTP, Face ID) | SwiftUI · iOS 17+ |
| `ios-medico/` | App móvil del Médico Especialista (cola, triaje, CIE-10, historia clínica privada, PDFs, notificaciones) | SwiftUI · iOS 17+ |
| `ios-admin/` | App móvil del Administrador (verificación de matrículas CMP y métricas globales) | SwiftUI · iOS 17+ |
| `ia-mobilenetv2/` | Entrenamiento e inferencia orquestada (`MobileNetV2` · 7 lesiones `HAM10000` + 3 inflamatorias) con recorte manual/automático `128×128 px` | Python · TensorFlow/Keras |

## Notas de Configuración
- En `backend-laravel/`, copia `.env.example` a `.env`, ejecuta `composer install`, `php artisan key:generate` y `php artisan migrate`.
- Las credenciales privadas (`.env`), la base local (`database.sqlite`) y las imágenes brutas de entrenamiento (`HAM10000`) están excluidas por seguridad y tamaño.
