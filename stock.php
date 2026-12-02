<?php
// Ajuste rápido de stock (+1 / −1). Responde JSON con la fila ya actualizada.
require_once 'includes/verificar_sesion.php';
require_once 'includes/vistas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_salida(['mensaje' => 'Método no permitido.'], 405);
requerir_permiso('encargado');
if (!csrf_valido()) json_salida(['mensaje' => 'Solicitud no válida. Recargá la página.'], 403);

$id = (int)($_POST['id'] ?? 0);
$delta = (int)($_POST['delta'] ?? 0);
if ($id <= 0 || !in_array($delta, [-1, 1], true)) json_salida(['mensaje' => 'Datos no válidos.'], 422);

$q = $pdo->prepare('SELECT stock FROM productos WHERE id = ?');
$q->execute([$id]);
$antes = $q->fetchColumn();   // para avisar solo cuando el stock cruza el mínimo

$st = $pdo->prepare('UPDATE productos SET stock = GREATEST(0, stock + ?) WHERE id = ?');
$st->bindValue(1, $delta, PDO::PARAM_INT);
$st->bindValue(2, $id, PDO::PARAM_INT);
$st->execute();

$st = $pdo->prepare('SELECT p.*, c.nombre AS categoria FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE p.id = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) json_salida(['mensaje' => 'El producto no existe.'], 404);

// Aviso en tiempo real a Administrador y Encargado cuando el stock baja del mínimo
if ($antes !== false && $delta < 0 && (int)$antes > (int)$p['stock_minimo'] && (int)$p['stock'] <= (int)$p['stock_minimo']) {
    require_once 'includes/notificar.php';
    avisar_stock_bajo($pdo, $p['nombre'], $p['codigo'], (int)$p['stock'], (int)$p['stock_minimo'], (int)$_SESSION['id']);
}

json_salida(['html' => fila_producto($p, true), 'stock' => (int)$p['stock']]);
