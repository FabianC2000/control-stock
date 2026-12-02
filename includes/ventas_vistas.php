<?php
// Piezas de HTML y consultas de ventas que se reutilizan en varias páginas
require_once __DIR__ . '/funciones.php';

function numero_venta(int $id): string { return 'V-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT); }

// [clase CSS, texto, icono]
function estado_venta(string $estado): array {
    return match ($estado) {
        'entregado' => ['ok', 'Entregada', 'ok'],
        'cancelado' => ['sin', 'Cancelada', 'error'],
        default     => ['bajo', 'Pendiente', 'reloj'],
    };
}

// Una fila de la tabla de ventas. $acciones = true agrega los botones Entregar / Cancelar
function fila_venta(array $v, bool $acciones): string {
    [$clave, $texto, $icono] = estado_venta($v['estado']);
    $ini = mb_strtoupper(mb_substr($v['cliente'], 0, 2));
    $unid = (int)$v['unidades'];
    ob_start(); ?>
<tr data-id="<?= (int)$v['id'] ?>">
  <td>
    <div class="celda-principal">
      <span class="avatar"><?= e($ini) ?></span>
      <div class="min-w-0"><strong class="texto-cortado"><?= e($v['cliente']) ?></strong><span class="mono"><?= e(numero_venta((int)$v['id'])) ?> · <?= $unid ?> <?= $unid === 1 ? 'unidad' : 'unidades' ?></span></div>
    </div>
  </td>
  <td data-label="Vendedor"><?= e($v['vend_nombre'] . ' ' . $v['vend_apellido']) ?></td>
  <td class="texto-3" data-label="Fecha"><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
  <td class="num" data-label="Total"><?= e(moneda((float)$v['total'])) ?></td>
  <td data-label="Estado"><span class="estado estado-<?= e($clave) ?>"><?= ico($icono) ?><?= e($texto) ?></span></td>
  <?php if ($acciones): ?>
  <td class="text-end" data-label="Acciones">
    <?php if ($v['estado'] === 'pendiente'): ?>
      <form method="POST" action="venta_estado.php" class="d-inline">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
        <button type="submit" name="estado" value="entregado" class="btn btn-sm btn-acento">Entregar</button>
        <button type="submit" name="estado" value="cancelado" class="btn btn-sm btn-outline-secondary">Cancelar</button>
      </form>
    <?php else: ?><span class="texto-3">—</span><?php endif; ?>
  </td>
  <?php endif; ?>
</tr>
<?php return trim(ob_get_clean());
}

// Ventas filtradas. $f: q, estado ('', pendiente, entregado, cancelado), periodo ('', hoy, 7d, mes)
function consultar_ventas(PDO $pdo, array $f): array {
    $donde = [];
    $par = [];
    if (($f['q'] ?? '') !== '') {
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        $num = (int)preg_replace('/\D/', '', $f['q']);
        $donde[] = "(v.cliente LIKE ? OR CONCAT(u.nombre, ' ', u.apellido) LIKE ?" . ($num > 0 ? ' OR v.id = ?' : '') . ')';
        array_push($par, $like, $like);
        if ($num > 0) $par[] = $num;
    }
    if (in_array($f['estado'] ?? '', ['pendiente', 'entregado', 'cancelado'], true)) { $donde[] = 'v.estado = ?'; $par[] = $f['estado']; }
    $periodos = [
        'hoy' => 'DATE(v.fecha) = CURDATE()',
        '7d'  => 'v.fecha >= NOW() - INTERVAL 7 DAY',
        'mes' => "DATE_FORMAT(v.fecha, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')",
    ];
    if (isset($periodos[$f['periodo'] ?? ''])) $donde[] = $periodos[$f['periodo']];

    $sql = 'SELECT v.*, u.nombre AS vend_nombre, u.apellido AS vend_apellido,
                   (SELECT COALESCE(SUM(cantidad), 0) FROM venta_items WHERE venta_id = v.id) AS unidades
            FROM ventas v JOIN usuarios u ON u.id = v.usuario_id'
         . ($donde ? ' WHERE ' . implode(' AND ', $donde) : '')
         . ' ORDER BY v.fecha DESC, v.id DESC LIMIT 200';
    $st = $pdo->prepare($sql);
    $st->execute($par);
    return $st->fetchAll();
}

// Un renglón del formulario de nueva venta (lo usa venta.js)
function renglon_venta(array $productos, $seleccionado = '', int $cantidad = 1): string {
    ob_start(); ?>
<div class="renglon" data-renglon>
  <select class="form-select" name="producto_id[]" aria-label="Producto">
    <option value="">Elegí un producto…</option>
    <?php foreach ($productos as $p): $sin = (int)$p['stock'] === 0; ?>
      <option value="<?= (int)$p['id'] ?>" data-precio="<?= e($p['precio']) ?>" data-stock="<?= (int)$p['stock'] ?>"<?= (int)$seleccionado === (int)$p['id'] ? ' selected' : '' ?><?= $sin ? ' disabled' : '' ?>><?= e($p['nombre']) ?> · <?= e($p['codigo']) ?> (<?= $sin ? 'sin stock' : 'stock ' . (int)$p['stock'] ?>)</option>
    <?php endforeach; ?>
  </select>
  <div class="cantidad">
    <button type="button" class="ajuste-btn" data-cant="-1" aria-label="Restar una unidad"><?= ico('menos') ?></button>
    <input type="number" class="form-control" name="cantidad[]" value="<?= $cantidad ?>" min="1" max="999" inputmode="numeric" aria-label="Cantidad">
    <button type="button" class="ajuste-btn" data-cant="1" aria-label="Sumar una unidad"><?= ico('mas') ?></button>
  </div>
  <strong class="subtotal">$ 0,00</strong>
  <button type="button" class="btn-icono" data-quitar aria-label="Quitar este renglón"><?= ico('cerrar') ?></button>
  <p class="renglon-aviso" aria-live="polite"></p>
</div>
<?php return trim(ob_get_clean());
}
