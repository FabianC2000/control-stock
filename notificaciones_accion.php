<?php
// Marca notificaciones como leídas (por HTTP, para que quede guardado aunque falle el WebSocket)
require_once 'includes/verificar_sesion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_salida(['mensaje' => 'Método no permitido.'], 405);
requerir_login();
if (!csrf_valido()) json_salida(['mensaje' => 'Solicitud no válida. Recargá la página.'], 403);

$accion = $_POST['accion'] ?? '';
if ($accion === 'leer') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) json_salida(['mensaje' => 'Datos no válidos.'], 422);
    $pdo->prepare('UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_id = ?')->execute([$id, $_SESSION['id']]);
} elseif ($accion === 'todas') {
    $pdo->prepare('UPDATE notificaciones SET leida = 1 WHERE usuario_id = ? AND leida = 0')->execute([$_SESSION['id']]);
} else {
    json_salida(['mensaje' => 'Acción no válida.'], 422);
}

json_salida(['no_leidas' => no_leidas($pdo)]);
