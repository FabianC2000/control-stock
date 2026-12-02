# Sistema de Control de Stock

Proyecto integrador de **Diseño de Interface** — Tecnicatura Superior en Desarrollo de Software, IES N°11 (3° año).
Autor: Fabian Francisco Coria · Docente: Castro Abraham

Sistema web para gestionar productos, stock y ventas, con usuarios por rol, panel con gráficos y notificaciones en tiempo real.

- **Sitio publicado:** `[COMPLETAR: https://tu-servicio.onrender.com]`
- **Repositorio:** `[COMPLETAR: https://github.com/tu-usuario/control-stock]`

> El plan gratuito de Render pone el servicio en reposo cuando no recibe visitas: la primera carga puede tardar unos segundos.

## Funciones

| Módulo | Qué hace |
|---|---|
| Acceso y roles | Registro, inicio y cierre de sesión; roles Administrador, Encargado, Empleado e Invitado |
| Productos | Listado con filtros sin recargar, ajuste rápido de stock, búsqueda rápida (Ctrl + K) |
| Ventas | Alta de ventas con total instantáneo, control de stock, estados y devolución de stock al cancelar |
| Dashboard | Indicadores, gráficos de ventas por mes y por categoría, más vendidos |
| Notificaciones | Avisos de ventas y stock bajo; mensajes entre usuarios en tiempo real (WebSockets) |

## Tecnologías

HTML5 · CSS3 · Bootstrap 5 · JavaScript (ES6) · Chart.js · PHP 8 (PDO) · MySQL · Ratchet (WebSockets) · Docker · Git y GitHub · Render

## Estructura

```
/
├── index.php, login.php, registro.php, dashboard.php, productos.php, ventas.php ...
├── includes/          configuración, conexión, sesión y funciones (bloqueado desde el navegador)
├── assets/            css/ y js/
├── ws/servidor.php    servidor WebSocket (solo en desarrollo local)
├── sql/base_datos.sql base de datos completa con datos de ejemplo
├── Dockerfile · render.yaml · .htaccess · health.php   publicación
└── .env.example       modelo de variables de entorno
```

## Ejecutar en tu PC (XAMPP)

1. Copiá la carpeta del proyecto a `htdocs/tp12_deploy/`.
2. Importá `sql/base_datos.sql` en phpMyAdmin. Antes creá una base llamada `control_stock` y seleccionala.
3. *(Opcional)* Copiá `.env.example` como `.env` si tus datos no son los de XAMPP (puerto `3307`, usuario `root`, sin contraseña).
4. Abrí `http://localhost/tp12_deploy/`.
5. *(Opcional, notificaciones en vivo)* doble clic en `iniciar_websocket.bat` (o `php ws/servidor.php`). Ratchet ya viene en `ws/ratchet.phar`; con `composer install` se usa `vendor/` en su lugar.

### Usuarios de prueba

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@controlstock.local | Admin2026! |
| Encargado | encargado@controlstock.local | Encargado2026! |
| Empleado | empleado@controlstock.local | Empleado2026! |
| Invitado | invitado@controlstock.local | Invitado2026! |

**Cambiá estas contraseñas antes de usar el sistema con datos reales.**

## Variables de entorno

| Variable | Para qué sirve | Ejemplo |
|---|---|---|
| `DB_HOST` | Servidor de la base de datos | `gateway01.xxxx.tidbcloud.com` |
| `DB_PORT` | Puerto | `4000` |
| `DB_NAME` | Nombre de la base | `control_stock` |
| `DB_USER` / `DB_PASS` | Credenciales | las que da tu proveedor |
| `DB_SSL` | Conexión cifrada (obligatoria en la nube) | `true` |
| `APP_DEBUG` | Muestra el detalle de los errores | `false` en producción |
| `WS_ACTIVO` | Activa el WebSocket | `false` en Render gratuito |
| `WS_SECRETO` | Clave para firmar el token del WebSocket | texto largo y aleatorio |

## Publicar en GitHub

```bash
git init
git add .
git commit -m "Versión inicial del proyecto"
git branch -M main
git remote add origin https://github.com/TU-USUARIO/control-stock.git
git push -u origin main
```

Antes del primer `git add .`, comprobá con `git status` que **no aparezca `.env`**.

## Deploy en Render

1. Creá una base de datos MySQL en la nube (ver abajo) e importá `sql/base_datos.sql`.
2. En [render.com](https://render.com): **New + → Web Service** y conectá el repositorio de GitHub.
3. Elegí **Docker** como lenguaje (Render usa el `Dockerfile`) y el plan **Free**.
4. Cargá las variables de entorno de la tabla de arriba (`DB_*`, `DB_SSL=true`, `WS_ACTIVO=false`).
5. En *Advanced*, poné **Health Check Path** = `/health.php`.
6. **Create Web Service**. Cuando termine el build, abrí la URL `*.onrender.com`.

También podés usar el archivo `render.yaml` (**New + → Blueprint**) y completar solo los valores secretos.

### Base de datos en la nube

Render no ofrece MySQL gratuito. Una opción compatible con este proyecto es **TiDB Cloud Starter** (compatible con MySQL; exige conexión cifrada, por eso `DB_SSL=true`; el puerto suele ser `4000`). Copiá host, puerto, usuario y contraseña desde el botón *Connect* y cargalos en Render.
Importá `sql/base_datos.sql` con MySQL Workbench, DBeaver o la línea de comandos usando esos datos de conexión y SSL activado.

> Aiven retiró su plan gratuito de MySQL (no se pueden crear servicios nuevos desde el 6 de noviembre de 2026).

## Problemas frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| Página en blanco o error 500 | No conecta a la base | Revisá `DB_*` y `DB_SSL`; poné `APP_DEBUG=true` un momento y mirá los *Logs* de Render |
| Render dice "no open ports detected" | Apache no escucha en `PORT` | No quites la línea `ENV PORT` ni los `sed` del `Dockerfile` |
| Te desloguea seguido | El plan gratuito reinicia el servicio y se pierden las sesiones | Es una limitación del plan gratuito |
| Los números de venta saltan (V-30001) | TiDB reserva bloques de IDs | Es normal; no afecta el funcionamiento |
| El estado dice "Tiempo real desactivado" | `WS_ACTIVO=false` | Esperado en Render gratuito; el historial de avisos funciona igual |
