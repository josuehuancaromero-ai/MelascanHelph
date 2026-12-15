# Pulso · Monitor ESP32

## Abrir la página localmente

1. Descomprime el ZIP y abre una terminal en la carpeta `pulso-monitor-esp32`.
2. Ejecuta `python3 -m http.server --bind 127.0.0.1 --directory dist 8000`.
3. Abre <http://127.0.0.1:8000/> en tu navegador.

La página arranca en modo demostración. Usa **Simular pausa de envío** para probar el aviso de 60 segundos. Para alojarla, publica el contenido de `dist` con un servidor de archivos estáticos.

## Activar los datos reales

1. Abre el SQL Editor del proyecto Supabase y ejecuta `supabase/activar-panel.sql` como administrador.
2. En **Authentication → Users**, crea o identifica una cuenta confirmada con correo y contraseña. Autorízala ejecutando las últimas cuatro líneas del SQL sin los guiones iniciales y con el correo de esa cuenta.
3. En la página, pulsa **Conectar a Supabase** e inicia sesión con la cuenta autorizada.

`dist/config.js` contiene la URL y la clave publicable del proyecto configurado. Modifica estos valores si vas a usar otro proyecto. El ESP32 debe estar enviando lecturas a Supabase para que el panel reciba datos nuevos.
