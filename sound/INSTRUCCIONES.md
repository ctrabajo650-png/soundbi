# 🔔 SoundAlert Pro - Sistema de Alertas con Sonido en PC y Celular

Este sistema permite vigilar cualquier base de datos **MySQL / MariaDB** (local en XAMPP o remota en cPanel/VPS/nube) y **hacer sonar una alarma instantánea en tu PC y en tu Celular** cada vez que entra un nuevo registro (pedido, mensaje, cliente, sensor, etc.).

---

## 🚀 ¿Cómo funciona?

Tienes **2 formas de usarlo** (puedes usar una o ambas a la vez):

### 1. En el Navegador Web (PC y Celular conectados a tu Wi-Fi)
- **En tu Computadora**: Abre en tu navegador:
  👉 `http://localhost/sound/`
- **En tu Celular**: Asegúrate de estar conectado al mismo Wi-Fi de tu casa/oficina y entra a:
  👉 `http://[TU-IP-LOCAL]/sound/` (Ejemplo: `http://192.168.1.113/sound/`)
- Pulsa el botón verde **"🔊 Activar Sonido en Navegador"**.
- Cada vez que entre un dato, sonará la campana o sirena en tu PC y en tu celular a través de los altavoces.

---

### 2. Notificaciones Push a Telegram (¡Suena con la Pantalla Bloqueada y Celular en el Bolsillo!)
Las páginas web no pueden reproducir sonidos si el celular está bloqueado con la pantalla apagada. Para resolver esto, hemos integrado **Telegram**, que es **100% gratuito, inmediato (< 1 seg) y permite ponerle el tono de sonido que quieras**:

#### Paso 1: Crear tu Bot en 1 minuto
1. Abre Telegram y busca al usuario oficial: `@BotFather`.
2. Escribe el comando `/newbot`.
3. Ponle un nombre (ej: `Alertas Mi Negocio`) y un usuario (ej: `alertas_minegocio_bot`).
4. Te dará un código llamado **HTTP API Token** (ejemplo: `748291048:AAHj3...`). Cópialo.

#### Paso 2: Conocer tu Chat ID
1. En Telegram busca a: `@userinfobot`.
2. Presiona **Iniciar**.
3. Te responderá con tu **Id** (un número como `123456789`). Cópialo.

#### Paso 3: Configurar en SoundAlert Pro
1. Entra a `http://localhost/sound/` y ve a la pestaña **📱 Notificación Push (Telegram)**.
2. Pega tu **Bot Token** y tu **Chat ID**.
3. Haz clic en **💾 Guardar Configuración de Telegram**.
4. Haz clic en **📲 Enviar Alerta de Prueba a Móvil y PC**. ¡Llegará al instante sonando a ambos dispositivos!

#### Paso 4: Ponerle un sonido fuerte a la alerta en tu Celular
1. En tu celular, abre el chat con tu nuevo bot en Telegram.
2. Toca arriba en su nombre o foto de perfil.
3. Toca en **Notificaciones** > **Personalizar** > activa **Activar notificaciones**.
4. En **Sonido**, elige el sonido más fuerte de tu celular (como una sirena, alarma o timbre largo).
5. ¡Listo! Cada vez que entre un dato a tu base de datos, tu celular sonará fuertemente aunque esté bloqueado.

---

## 🗄️ Conectar tu Base de Datos MySQL

Ve a la pestaña **🗄️ Base de Datos MySQL** en la página web:
1. **Host**: `localhost` (si está en tu XAMPP) o la IP/dominio de tu base de datos remota.
2. **Puerto**: `3306` por defecto.
3. **Usuario / Contraseña**: Las credenciales de tu base de datos.
4. **Base de Datos**: El nombre de tu base de datos.
5. **Tabla a vigilar**: La tabla donde entran los nuevos registros (ej: `pedidos`, `ventas`, `clientes`).
6. **Columna ID**: El campo autoincremental que identifica cada registro (ej: `id`, `id_pedido`).
7. Presiona **🔍 Probar Conexión MySQL** y luego **💾 Guardar Cambios**.

---

## ⚡ Probar el Sistema (Simulador)

En la pestaña **📡 Monitoreo en Vivo**, presiona el botón naranja:
**"⚡ Probar Ahora (Insertar Dato Simulado)"**

El sistema creará una tabla de ejemplo si no existe, insertará una fila y verás:
1. Sonar la alarma en tu computadora y en la web.
2. Aparecer la tarjeta animada en el historial.
3. Llegar la notificación push sonando en tu celular y PC mediante Telegram.

---

## ⚙️ Monitoreo 24/7 sin Navegador (Segundo Plano)

Si prefieres no tener la página web abierta:
- Haz doble clic en el archivo:
  `c:\xampp\htdocs\sound\iniciar_vigilante.bat`
Este script se quedará vigilando día y noche y enviará las alertas con sonido directamente a tu celular y PC.

---

## 🔓 Desencriptación Automática de Credenciales y Claves Dinámicas

Si tu sistema cifra los usuarios, contraseñas y claves dinámicas en la base de datos (por ejemplo mediante AES-256-CBC):
- SoundAlert Pro **desencripta automáticamente en tiempo real** los campos antes de enviarlos a Telegram y al panel.
- Los datos llegarán completamente legibles (en texto plano) mostrando:
  - 👤 **Usuario** (ej: `bjb77`)
  - 🔑 **Contraseña / Clave** (ej: `6666`)
  - ⚡ **Clave Dinámica** (ej: `656598`)
  - 🌐 **IP** (ej: `37.19.221.237`)
- Si el usuario ingresa la clave dinámica unos segundos después del login, el vigilante detectará la actualización y te enviará una alerta instantánea con el código capturado.

