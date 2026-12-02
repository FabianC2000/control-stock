<?php
require_once 'includes/verificar_sesion.php';
require_once 'includes/ventas_vistas.php';
require_once 'includes/notificar.php';
requerir_permiso('empleado');

$productos = $pdo->query('SELECT id, codigo, nombre, precio, stock FROM productos ORDER BY nombre')->fetchAll();
$cliente = '';
$lineas = [['producto_id' => '', 'cantidad' => 1]];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        $errores[] = 'Solicitud no válida. Recargá la página e intentá de nuevo.';
    } else {
        $cliente = trim($_POST['cliente'] ?? '');
        if (mb_strlen($cliente) > 80) $errores[] = 'El nombre del cliente no puede superar los 80 caracteres.';

        $ids   = $_POST['producto_id'] ?? [];
        $cants = $_POST['cantidad'] ?? [];
        $lineas = [];
        $pedido = [];   // producto_id => cantidad total (une renglones repetidos)
        if (is_array($ids) && is_array($cants)) {
            foreach ($ids as $i => $id) {
                $id = (int)$id;
                $c = filter_var($cants[$i] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);
                $lineas[] = ['producto_id' => $id ?: '', 'cantidad' => $c === false ? 1 : $c];
                if ($id > 0) {
                    if ($c === false) $errores[] = 'Las cantidades deben ser números enteros entre 1 y 999.';
                    else $pedido[$id] = ($pedido[$id] ?? 0) + $c;
                }
            }
        }
        if (!$lineas) $lineas = [['producto_id' => '', 'cantidad' => 1]];
        if (!$pedido && !$errores) $errores[] = 'Agregá al menos un producto a la venta.';

        if (!$errores) {
            try {
                $pdo->beginTransaction();
                // Se bloquean los productos para que dos ventas simultáneas no descuenten el mismo stock
                $marcas = implode(',', array_fill(0, count($pedido), '?'));
                $st = $pdo->prepare("SELECT id, codigo, nombre, precio, stock, stock_minimo FROM productos WHERE id IN ($marcas) FOR UPDATE");
                $st->execute(array_keys($pedido));
                $filas = [];
                foreach ($st->fetchAll() as $r) $filas[(int)$r['id']] = $r;

                foreach ($pedido as $id => $c) {
                    if (!isset($filas[$id])) $errores[] = 'Uno de los productos elegidos ya no existe.';
                    elseif ((int)$filas[$id]['stock'] < $c) $errores[] = 'No hay stock suficiente de ' . $filas[$id]['nombre'] . ' (disponible: ' . (int)$filas[$id]['stock'] . ').';
                }
                if ($errores) {
                    $pdo->rollBack();
                } else {
                    $total = 0.0;
                    foreach ($pedido as $id => $c) $total += (float)$filas[$id]['precio'] * $c;   // el precio sale de la base, nunca del navegador

                    $pdo->prepare('INSERT INTO ventas (usuario_id, cliente, total, estado) VALUES (?, ?, ?, ?)')
                        ->execute([$_SESSION['id'], $cliente !== '' ? $cliente : 'Consumidor final', round($total, 2), 'pendiente']);
                    $ventaId = (int)$pdo->lastInsertId();

                    $item = $pdo->prepare('INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)');
                    $baja = $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ?');
                    foreach ($pedido as $id => $c) {
                        $item->execute([$ventaId, $id, $c, $filas[$id]['precio']]);
                        $baja->execute([$c, $id]);
                    }
                    $pdo->commit();

                    // Avisos en tiempo real (nunca interrumpen la venta si fallan)
                    $yo = (int)$_SESSION['id'];
                    notificar_roles($pdo, ['admin', 'encargado'], 'venta', 'Nueva venta ' . numero_venta($ventaId),
                        $_SESSION['nombre'] . ' registró una venta de ' . moneda($total) . ' para ' . ($cliente !== '' ? $cliente : 'Consumidor final') . '.',
                        'ventas.php?q=' . numero_venta($ventaId), $yo, $yo);
                    foreach ($pedido as $id => $c) {
                        $despues = (int)$filas[$id]['stock'] - $c;
                        if ((int)$filas[$id]['stock'] > (int)$filas[$id]['stock_minimo'] && $despues <= (int)$filas[$id]['stock_minimo']) {
                            avisar_stock_bajo($pdo, $filas[$id]['nombre'], $filas[$id]['codigo'], $despues, (int)$filas[$id]['stock_minimo'], $yo);
                        }
                    }
                    flash('ok', 'Venta ' . numero_venta($ventaId) . ' registrada por ' . moneda($total) . '.');
                    header('Location: ventas.php');
                    exit;
                }
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errores[] = 'No se pudo registrar la venta. Intentá de nuevo.';
            }
        }
    }
}

inicio_pagina('Nueva venta', 'ventas');
?>
<div class="encabezado">
  <div>
    <p class="encabezado-pre">Comercial</p>
    <h1>Nueva venta</h1>
    <p class="encabezado-sub">Elegí los productos y las cantidades. El total se calcula al instante y el stock se descuenta al confirmar.</p>
  </div>
</div>

<?php if ($errores): ?>
  <div class="alerta alerta-error" id="resumenErrores" role="alert" tabindex="-1">
    <?= ico('error') ?>
    <div><strong>No se pudo registrar la venta:</strong>
      <ul class="mb-0"><?php foreach (array_unique($errores) as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
    </div>
  </div>
<?php endif; ?>

<form method="POST" id="formVenta" action="venta_nueva.php" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <div class="venta">
    <section class="tarjeta">
      <div class="mb-4">
        <label class="form-label" for="cliente">Cliente <span class="texto-3">(opcional)</span></label>
        <input type="text" class="form-control" id="cliente" name="cliente" value="<?= e($cliente) ?>" maxlength="80" placeholder="Consumidor final" autocomplete="off">
      </div>

      <div class="renglon-cabeza" aria-hidden="true"><span>Producto</span><span>Cantidad</span><span>Subtotal</span><span></span></div>
      <div class="renglones" id="renglones">
        <?php foreach ($lineas as $l) echo renglon_venta($productos, $l['producto_id'], (int)$l['cantidad']), "\n"; ?>
      </div>
      <template id="plantillaRenglon"><?= renglon_venta($productos) ?></template>

      <button type="button" class="btn btn-sm btn-outline-secondary mt-3" id="agregarRenglon"><?= ico('mas') ?>Agregar otro producto</button>
    </section>

    <aside class="venta-resumen" aria-label="Resumen de la venta">
      <h2>Resumen</h2>
      <dl>
        <div><dt>Productos distintos</dt><dd id="resProductos">0</dd></div>
        <div><dt>Unidades</dt><dd id="resUnidades">0</dd></div>
      </dl>
      <div class="venta-total"><span>Total</span><strong id="resTotal">$ 0,00</strong></div>
      <button type="submit" class="btn btn-acento w-100">Confirmar venta</button>
      <a href="ventas.php" class="btn btn-outline-secondary w-100 mt-2">Cancelar</a>
    </aside>
  </div>
</form>
<?php fin_pagina(['venta.js']);
