<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Política de Privacidad y Aviso Médico · MELASCAN</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f7fc; color: #172b3d; margin: 0; padding: 2rem 1rem; line-height: 1.65; }
        .container { max-width: 820px; margin: 0 auto; background: #fff; border-radius: 18px; padding: 2.2rem; box-shadow: 0 10px 35px rgba(23, 43, 61, 0.08); }
        h1 { color: #0d4770; margin-top: 0; font-size: 1.75rem; }
        h2 { color: #1775a6; font-size: 1.15rem; margin-top: 1.6rem; }
        .badge { display: inline-block; background: #e8f5fc; color: #1775a6; font-weight: 700; font-size: 0.78rem; padding: 4px 12px; border-radius: 99px; margin-bottom: 12px; }
        .warning { background: #fff8ed; border-left: 4px solid #ed8f1f; padding: 1rem 1.2rem; border-radius: 8px; margin: 1.2rem 0; }
        footer { margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #e5edf3; font-size: 0.85rem; color: #718295; }
    </style>
</head>
<body>
<main class="container">
    <span class="badge">MELASCAN · DOCUMENTO LEGAL Y CLÍNICO</span>
    <h1>Política de Privacidad y Aviso Médico</h1>
    <p><strong>Última actualización:</strong> {{ now()->format('d/m/Y') }}</p>

    <div class="warning">
        <strong>Aviso Médico Importante:</strong> MELASCAN es una herramienta de orientación preventiva, triaje dermatológico (Regla ABCDE) y gestión de citas. Los resultados mostrados en la aplicación no constituyen un diagnóstico médico definitivo ni sustituyen la valoración presencial de un profesional de la salud.
    </div>

    <h2>1. Datos Personales y Clínicos Recopilados</h2>
    <p>Para brindar el servicio de monitoreo dermatológico y enlace médico, MELASCAN recopila los datos de registro (nombre, correo electrónico), características de fototipo (tono de piel y color de cabello), respuestas del cuestionario ABCDE, fotografías de lesiones cutáneas e historial de citas y consultas médicas.</p>

    <h2>2. Uso de Cámara, Galería y Ubicación</h2>
    <ul>
        <li><strong>Cámara y Galería:</strong> Se utilizan exclusivamente para capturar o seleccionar fotografías de lesiones cutáneas y registrar su evolución temporal para revisión médica.</li>
        <li><strong>Ubicación (GPS):</strong> Se utiliza únicamente cuando el usuario accede al módulo de hospitales cercanos para mostrar centros dermatológicos próximos a su ubicación actual.</li>
        <li><strong>Face ID / Código Biométrico:</strong> En las aplicaciones para Especialistas y Administradores, se emplea para proteger el acceso local a los expedientes clínicos.</li>
    </ul>

    <h2>3. Seguridad y Almacenamiento</h2>
    <p>Las comunicaciones entre las aplicaciones móviles y el servidor utilizan tokens de sesión cifrados en el Keychain del dispositivo. Las fotografías clínicas y los expedientes se almacenan de forma privada y solo son accesibles por el paciente titular y el especialista asignado.</p>

    <h2>4. Derechos del Usuario y Eliminación de Cuenta</h2>
    <p>El usuario puede actualizar su perfil clínico en cualquier momento y solicitar la exportación de su historial en formato PDF o la eliminación de su cuenta y fotografías clínicas escribiendo al equipo de soporte administrativo de MELASCAN.</p>

    <footer>
        MELASCAN — Plataforma de Monitoreo Dermatológico y Gestión Médica.
    </footer>
</main>
</body>
</html>
