# Melascan Admin iOS (Portal Administrativo en Xcode)

Aplicación nativa iOS desarrollada en **SwiftUI** (iOS 17.0+) para el **Administrador de MELASCAN**, enlazada con **Melascan Médico**, **Melascan Paciente** y la base de datos central de **Laravel (`database/database.sqlite`)**.

---

## 🛡️ Flujo de Autorización de Médicos

1. **Médico solicita cuenta (App `MelascanMedico`):**
   - El especialista llena el formulario de registro (*Nombre, Correo profesional, Matrícula, Especialidad, Teléfono, Contraseña*).
   - Su cuenta queda creada con estado **`pending`** y **no puede iniciar sesión** hasta ser autorizada.
2. **Administrador revisa y autoriza (App `MelascanAdmin`):**
   - El administrador recibe la solicitud en la pestaña **Solicitudes** (con insignia de notificación con la cantidad de pendientes).
   - Revisa la matrícula profesional, especialidad, correo y fecha de solicitud.
   - Presiona **"Autorizar Cuenta"** (cambia `status = 'approved'` en `database/database.sqlite`) o **"Rechazar"** (`status = 'rejected'`).
3. **Activación inmediata:**
   - En cuanto el Administrador autoriza la cuenta, el médico ya puede iniciar sesión en **Melascan Médico** y aparece disponible para recibir citas en **Melascan Paciente**.

---

## 🚀 Cómo abrir y probar

```bash
open /Users/user/Desktop/melascam-admin-ios/MelascanAdmin.xcodeproj
```

*(Para sincronizar en tiempo real entre las 3 apps —Paciente, Médico y Admin— enciende el servidor de Laravel cuando quieras probarlas juntas con `php artisan serve --port=8000` dentro de `melascanhelp`).*
