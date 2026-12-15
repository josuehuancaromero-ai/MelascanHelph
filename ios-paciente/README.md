# Melascan iOS (Xcode Project)

Aplicación móvil nativa para iOS desarrollada en **SwiftUI** (iOS 17.0+) para el perfil de **Pacientes** de la plataforma **Melascan**.

---

## 📱 Características Principales

1. **Autoexamen y Evaluación ABCDE:**
   - Captura de fotos en tiempo real con la cámara del dispositivo o selección desde la galería.
   - Cuestionario clínico interactivo de la regla ABCDE (*Asimetría, Bordes, Color, Diámetro y Evolución*).
   - Factores clínicos complementarios (*síntomas de alarma, antecedentes familiares y zona anatómica*).
   - Ponderación por fototipo de piel y cabello (escala Fitzpatrick).
   - Cálculo del nivel de riesgo (*Bajo, Moderado, Alto*) en tiempo real con recomendaciones médicas preventivas.

2. **Evolución Fotográfica y Monitoreo:**
   - Línea temporal cronológica de lesiones registradas.
   - Registro de nuevas fotografías de control por zona anatómica con notas clínicas.
   - Cálculo y comparación visual de variaciones.

3. **Citas y Gestión Médica:**
   - Visualización del estado de citas en tiempo real (*Pendiente, En Triaje, Esperando Doctor, En Consulta, Finalizada*).
   - Agendamiento de nuevas citas con especialistas dermatológicos.

4. **Conexión con el Backend Laravel:**
   - Endpoint configurable desde la pantalla de perfil (`http://localhost:8000` o IP local de red).
   - **Modo Demostración / Offline** integrado para pruebas inmediatas sin requerir un servidor activo.

---

## 🚀 Cómo Abrir y Ejecutar el Proyecto

1. **Abrir en Xcode:**
   ```bash
   cd ~/Desktop/melascam-ios
   open Melascan.xcodeproj
   ```

2. **Ejecutar en Simulador o Dispositivo Físico:**
   - Selecciona cualquier simulador con **iOS 17.0 o superior** (por ejemplo: *iPhone 15 Pro, iPhone 16*).
   - Presiona `Cmd + R` para compilar y ejecutar.

---

## 📂 Estructura del Código

```
Melascan/
├── App/
│   └── MelascanApp.swift            # Punto de entrada de la aplicación (@main)
├── Models/
│   ├── User.swift                   # Modelo de usuario y perfil del paciente
│   ├── Evaluation.swift             # Modelo de evaluación ABCDE y riesgos
│   ├── EvolutionPhoto.swift         # Modelo de fotos de evolución
│   └── Appointment.swift            # Modelo de citas médicas
├── Services/
│   ├── RiskCalculator.swift         # Algoritmo de ponderación y riesgo clínico
│   └── APIService.swift             # Cliente HTTP / Multipart hacia Laravel y modo Demo
├── ViewModels/
│   ├── AuthViewModel.swift          # Estado de sesión del paciente
│   ├── EvaluationViewModel.swift    # Lógica del formulario ABCDE e historial
│   ├── EvolutionViewModel.swift     # Gestión de fotos cronológicas
│   └── AppointmentsViewModel.swift  # Agendamiento y listado de citas
├── Views/
│   ├── Main/
│   │   └── MainTabView.swift        # Barra de navegación principal
│   ├── Components/
│   │   ├── CameraPicker.swift       # Integración con UIImagePickerController
│   │   └── RiskBadgeView.swift      # Indicador visual de nivel de riesgo
│   ├── Home/
│   │   ├── HomeView.swift           # Pantalla de bienvenida y accesos directos
│   │   ├── ABCDEEvaluationView.swift # Formulario interactivo con cámara
│   │   └── EvaluationResultView.swift# Pantalla detallada de diagnóstico y recomendaciones
│   ├── Evolution/
│   │   ├── EvolutionGalleryView.swift # Galería temporal de seguimiento
│   │   └── AddEvolutionPhotoView.swift# Carga de fotos de control
│   ├── Appointments/
│   │   ├── AppointmentsView.swift   # Citas y estados
│   │   └── BookAppointmentView.swift# Agendamiento de consultas
│   ├── Profile/
│   │   └── ProfileView.swift        # Configuración de URL del servidor y datos
│   └── Auth/
│       └── LoginView.swift          # Inicio de sesión
└── Theme/
    └── AppTheme.swift               # Paleta de colores clínicos y estilos
```
