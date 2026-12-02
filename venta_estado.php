<?php
// Cambia el estado de una venta pendiente. Si se cancela, el stock vuelve al inventario.
require_once 'includes/verificar_sesion.php';
require_once 'includes/notificar.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ventas.php'); exit; }
requerir_permiso('encargado');

$id = (int)($_POST['id'] ?? 0);
$nuevo = $_POST['estado'] ?? '';

if (!csrf_valido()) {
    flash('error', 'Solicitud no válida.');
} elseif ($id <= 0 || !in_array($nuevo, ['entregado', 'cancelado'], true)) {
    flash('error', 'Datos no válidos.');
} else {
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT estado, usuario_id FROM ventas WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $fila = $st->fetch();
        $actual = $fila['estado'] ?? null;
        $vendedor = (int)($fila['usuario_id'] ?? 0);
        if ($actual !== 'pendiente') {
            $pdo->rollBack();
            flash('error', 'Solo se pueden modificar las ventas pendientes.');
        } else {
            if ($nuevo === 'cancelado') {
                $pdo->prepare('UPDATE productos p JOIN venta_items i ON i.producto_id = p.id SET p.stock = p.stock + i.cantidad WHERE i.venta_id = ?')->execute([$id]);
            }
            $pdo->prepare('UPDATE ventas SET estado = ? WHERE id = ?')->execute([$nuevo, $id]);
            $pdo->commit();
            // Le avisa en tiempo real a quien registró la venta
            if ($vendedor > 0 && $vendedor !== (int)$_SESSION['id']) {
                $num = 'V-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
                notificar_usuarios($pdo, [$vendedor], 'venta',
                    $nuevo === 'entregado' ? "Venta $num entregada" : "Venta $num cancelada",
                    $nuevo === 'entregado' ? 'Tu venta fue marcada como entregada.' : 'Tu venta fue cancelada y el stock volvió al inventario.',
                    'ventas.php?q=' . $num, (int)$_SESSION['id']);
            }
            flash('ok', $nuevo === 'entregado' ? 'Venta marcada como entregada.' : 'Venta cancelada. El stock volvió al inventario.');
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', 'No se pudo actualizar la venta.');
    }
}
header('Location: ventas.php');
exit;
