<?php
// Sesión segura, roles, CSRF, respuestas JSON, iconos y estructura común de las páginas
if (session_status() === PHP_SESSION_NONE) {
    // Detrás del proxy HTTPS del servidor en la nube, la cookie solo viaja por conexiones seguras
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'secure' => $https, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/conexion.php';
// Notificaciones en tiempo real (TP11): configuración y token del WebSocket
if (is_file(__DIR__ . '/ws_config.php')) require_once __DIR__ . '/ws_config.php';

const ROLES = [
    'admin'     => 'Administrador',
    'encargado' => 'Encargado',
    'empleado'  => 'Empleado',
    'invitado'  => 'Invitado',
];

// Qué permisos tiene cada rol:
//   empleado  = ver productos y stock
//   encargado = además, ajustar el stock
//   admin     = además, gestionar usuarios y roles
const PERMISOS = [
    'admin'     => ['admin', 'encargado', 'empleado'],
    'encargado' => ['encargado', 'empleado'],
    'empleado'  => ['empleado'],
    'invitado'  => [],
];

// Iconos de línea (24x24). Se dibujan con currentColor para heredar el color del texto.
const ICONOS = [
    'caja'     => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
    'persona'  => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'usuarios' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'panel'    => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
    'mas'      => '<path d="M5 12h14"/><path d="M12 5v14"/>',
    'menos'    => '<path d="M5 12h14"/>',
    'buscar'   => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    'ok'       => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
    'error'    => '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
    'alerta'   => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    'cerrar'   => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    'ir'       => '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
    'menu'     => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
    'salir'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
    'ojo'      => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
    'escudo'   => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
    'cartera'  => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
    'capas'    => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
    'grafico'  => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
    'recibo'   => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
    'reloj'    => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    'campana'  => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    'enviar'   => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
    'mensaje'  => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'tilde'    => '<path d="M20 6 9 17l-5-5"/>',
    'dobletilde' => '<path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/>',
    'info'     => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
];

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function ico(string $nombre): string {
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . (ICONOS[$nombre] ?? '') . '</svg>';
}

// Cantidad de notificaciones sin leer del usuario (0 si la tabla todavía no existe)
function no_leidas(PDO $pdo): int {
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM notificaciones WHERE usuario_id = ? AND leida = 0');
        $st->execute([$_SESSION['id'] ?? 0]);
        return (int)$st->fetchColumn();
    } catch (Throwable $t) { return 0; }
}

function moneda(float $n): string { return '$ ' . number_format($n, 2, ',', '.'); }

function iniciales(string $nombre, string $apellido): string {
    return mb_strtoupper(mb_substr($nombre, 0, 1) . mb_substr($apellido, 0, 1));
}

// ---- Respuestas JSON (para los pedidos que hace app.js con fetch) ----
function es_fetch(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'; }

function json_salida(array $datos, int $codigo = 200): void {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- Mensajes (se muestran como avisos flotantes) ----
function flash(string $tipo, string $texto): void { $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto]; }

// ---- CSRF ----
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_valido(): bool {
    $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return $t !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

// ---- Sesión y permisos ----
function logueado(): bool { return !empty($_SESSION['id']); }
function puede(string $permiso): bool {
    return logueado() && in_array($permiso, PERMISOS[$_SESSION['rol']] ?? [], true);
}

// =====================  ESTRUCTURA COMÚN DE LAS PÁGINAS  =====================

function cabecera(string $titulo): void { ?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <?php if (logueado() && function_exists('ws_token') && defined('WS_ACTIVO') && WS_ACTIVO): ?>
  <meta name="ws-url" content="<?= e(WS_URL) ?>">
  <meta name="ws-token" content="<?= e(ws_token((int)$_SESSION['id'], trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? '')))) ?>">
  <?php endif; ?>
  <title><?= e($titulo) ?> · Control de Stock</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/estilos.css">
  <link rel="stylesheet" href="assets/css/extra.css">
  <link rel="stylesheet" href="assets/css/notificaciones.css">
</head>
<body>
<?php }

function zona_avisos(): void {
    echo '<div class="zona-avisos" id="zonaAvisos" aria-live="polite">';
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $tipo = ($f['tipo'] === 'error') ? 'error' : 'ok';
        echo '<div class="toast-msg toast-' . $tipo . '" role="status" data-autocerrar>' . ico($tipo)
           . '<span>' . e($f['texto']) . '</span>'
           . '<button type="button" class="toast-cerrar" aria-label="Cerrar mensaje">' . ico('cerrar') . '</button></div>';
    }
    echo '</div>';
}

// Iconos que app.js clona para los avisos, errores y la búsqueda rápida
function plantillas(): void {
    $ids = ['iconoOk' => 'ok', 'iconoError' => 'error', 'iconoCerrar' => 'cerrar', 'iconoIr' => 'ir', 'iconoCaja' => 'caja', 'iconoPersona' => 'persona'];
    foreach ($ids as $id => $nombre) {
        echo '<template id="' . $id . '">' . ico($nombre) . '</template>';
    }
}

function scripts(array $extra = []): void {
    echo '<script src="assets/js/bootstrap.bundle.min.js"></script>';
    echo '<script src="assets/js/app.js"></script>';
    if (logueado() && is_file(__DIR__ . '/../assets/js/ws.js')) echo '<script src="assets/js/ws.js"></script>';
    foreach ($extra as $s) echo '<script src="assets/js/' . e($s) . '"></script>';
    echo '</body></html>';
}

// Páginas internas: menú lateral + barra superior + contenido
function inicio_pagina(string $titulo, string $activo = ''): void {
    global $pdo;
    cabecera($titulo);
    $hayNotif = is_file(__DIR__ . '/../notificaciones.php');
    $sinLeer = $hayNotif ? no_leidas($pdo) : 0;
    // Las secciones de ventas (TP10) aparecen solo si sus archivos existen
    $hayVentas = is_file(__DIR__ . '/../ventas.php');
    $items = [['dashboard.php', 'Panel', 'panel', 'panel']];
    if (puede('encargado') && is_file(__DIR__ . '/../dashboard_ventas.php')) $items[] = ['dashboard_ventas.php', 'Dashboard de ventas', 'grafico', 'dashboard_ventas'];
    if (puede('empleado')) $items[] = ['productos.php', 'Productos', 'caja', 'productos'];
    if (puede('empleado') && $hayVentas) $items[] = ['ventas.php', 'Ventas', 'recibo', 'ventas'];
    if (puede('admin'))    $items[] = ['usuarios.php', 'Usuarios', 'usuarios', 'usuarios'];
    if ($hayNotif)         $items[] = ['notificaciones.php', 'Notificaciones', 'campana', 'notificaciones'];
    $nombre = trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? ''));
    ?>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<div class="app">
  <aside class="lateral offcanvas-lg offcanvas-start" id="menuLateral" tabindex="-1" aria-label="Menú principal">
    <div class="lateral-marca">
      <span class="avatar avatar-acento"><?= ico('caja') ?></span>
      <div><strong>Control de Stock</strong><span>Sistema unificado · IES N°11</span></div>
      <button type="button" class="btn-icono ms-auto d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#menuLateral" aria-label="Cerrar menú"><?= ico('cerrar') ?></button>
    </div>
    <?php if (puede('empleado') && is_file(__DIR__ . '/../venta_nueva.php')): ?>
      <a class="btn btn-acento lateral-cta" href="venta_nueva.php"><?= ico('mas') ?>Nueva venta</a>
    <?php endif; ?>
    <div>
      <span class="lateral-titulo">Menú</span>
      <nav class="lateral-nav" aria-label="Secciones">
        <?php foreach ($items as [$url, $texto, $icono, $clave]): ?>
          <a href="<?= e($url) ?>"<?= $clave === $activo ? ' class="activo" aria-current="page"' : '' ?>><?= ico($icono) ?><?= e($texto) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="lateral-usuario">
      <span class="avatar"><?= e(iniciales($_SESSION['nombre'] ?? '', $_SESSION['apellido'] ?? '')) ?></span>
      <div class="min-w-0">
        <strong class="texto-cortado"><?= e($nombre) ?></strong>
        <span><?= e(ROLES[$_SESSION['rol'] ?? 'invitado']) ?></span>
      </div>
      <form method="POST" action="logout.php" class="ms-auto">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn-icono" title="Cerrar sesión" aria-label="Cerrar sesión"><?= ico('salir') ?></button>
      </form>
    </div>
  </aside>

  <div class="principal">
    <header class="barra">
      <button type="button" class="btn-icono d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#menuLateral" aria-controls="menuLateral" aria-label="Abrir menú"><?= ico('menu') ?></button>
      <button type="button" class="buscador-global" id="abrirPaleta">
        <?= ico('buscar') ?><span>Buscar productos o secciones…</span><kbd>Ctrl K</kbd>
      </button>
      <?php if ($hayNotif): ?>
        <a href="notificaciones.php" class="btn-icono campana<?= $sinLeer ? ' con-avisos' : '' ?>" id="campana" title="Notificaciones" aria-label="Notificaciones">
          <?= ico('campana') ?><span class="campana-cont" id="campanaCont"<?= $sinLeer ? '' : ' hidden' ?>><?= $sinLeer > 99 ? '99+' : $sinLeer ?></span>
        </a>
      <?php endif; ?>
    </header>
    <main class="contenido" id="contenido" tabindex="-1">
<?php }

function fin_pagina(array $extra = []): void { ?>
    </main>
    <footer class="pie"><span>© <?= date('Y') ?> Sistema de Control de Stock</span><span>Fabian Francisco Coria · IES N°11</span></footer>
  </div>
</div>
<?php zona_avisos(); plantillas(); ?>
<div class="modal fade paleta" id="paleta" tabindex="-1" aria-label="Búsqueda rápida" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="paleta-entrada">
        <?= ico('buscar') ?>
        <input type="search" id="paletaTexto" placeholder="Buscar productos o secciones…" autocomplete="off" aria-label="Buscar">
        <kbd>Esc</kbd>
      </div>
      <div class="paleta-resultados" id="paletaResultados" role="listbox"></div>
    </div>
  </div>
</div>
<?php scripts($extra);
}

// Páginas de acceso (login y registro): pantalla dividida
function inicio_acceso(string $titulo): void {
    cabecera($titulo); ?>
<div class="acceso">
  <aside class="acceso-arte" aria-hidden="true">
    <div class="acceso-marca"><span class="avatar avatar-acento"><?= ico('caja') ?></span><strong>Control de Stock</strong></div>
    <div class="acceso-texto">
      <h2>Tu inventario, siempre bajo control.</h2>
      <p>Cada persona ve solo lo que su rol le permite: consultar, ajustar stock o administrar el sistema.</p>
    </div>
    <div class="acceso-tarjetas">
      <div class="mini mini-1"><span>Unidades en stock</span><strong>1.250</strong><em class="sube"><?= ico('ir') ?> 8% este mes</em></div>
      <div class="mini mini-2"><span>Para reponer</span><strong>3 productos</strong><span class="barra-mini"><b></b></span></div>
      <div class="mini mini-3"><svg viewBox="0 0 260 52" preserveAspectRatio="none"><path d="M2 40 C 30 38, 40 20, 70 24 S 120 44, 150 28 S 210 6, 258 12"/></svg></div>
    </div>
  </aside>
  <main class="acceso-panel"><div class="acceso-caja">
<?php }

function fin_acceso(): void { ?>
  </div></main>
</div>
<?php zona_avisos(); plantillas(); scripts();
}
