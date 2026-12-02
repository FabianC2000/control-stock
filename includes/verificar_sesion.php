<?php
// Protección de rutas: login obligatorio, tiempo de inactividad y control por rol.
// Si el pedido viene de app.js (fetch) responde JSON; si no, redirige con un aviso.
require_once __DIR__ . '/funciones.php';

const INACTIVIDAD_MAX = 1800; // 30 minutos

function denegar(int $codigo, string $mensaje, string $destino): void {
    if (es_fetch()) json_salida(['mensaje' => $mensaje], $codigo);
    flash('error', $mensaje);
    header('Location: ' . $destino);
    exit;
}

function requerir_login(): void {
    if (!logueado()) denegar(401, 'Iniciá sesión para continuar.', 'login.php');
    if (time() - ($_SESSION['ultima'] ?? 0) > INACTIVIDAD_MAX) {
        $_SESSION = [];
        denegar(401, 'Tu sesión expiró por inactividad. Ingresá de nuevo.', 'login.php');
    }
    $_SESSION['ultima'] = time();
}

// $permiso: 'admin' | 'encargado' | 'empleado'
function requerir_permiso(string $permiso): void {
    requerir_login();
    if (!puede($permiso)) denegar(403, 'No tenés permisos para acceder a esa sección.', 'dashboard.php');
}
