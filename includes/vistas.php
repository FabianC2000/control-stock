<?php
// Piezas de HTML y consultas de productos que se reutilizan en varias páginas
require_once __DIR__ . '/funciones.php';

function estado_stock(int $stock, int $minimo): array {
    if ($stock === 0)       return ['sin', 'Sin stock', 'error'];
    if ($stock <= $minimo)  return ['bajo', 'Stock bajo', 'alerta'];
    return ['ok', 'Disponible', 'ok'];
}

function clase_categoria(int $id): string { return 'cat-' . ((($id - 1) % 5) + 1); }

// Una fila de la tabla de productos. $ajustar = true muestra los botones − / +
function fila_producto(array $p, bool $ajustar): string {
    [$clave, $texto, $icono] = estado_stock((int)$p['stock'], (int)$p['stock_minimo']);
    $min = (int)$p['stock_minimo'];
    $pct = $min > 0 ? min(1, $p['stock'] / ($min * 3)) : ($p['stock'] > 0 ? 1 : 0);
    ob_start(); ?>
<tr data-id="<?= (int)$p['id'] ?>">
  <td>
    <div class="celda-principal">
      <span class="avatar <?= e(clase_categoria((int)$p['categoria_id'])) ?>"><?= ico('caja') ?></span>
      <div class="min-w-0"><strong class="texto-cortado"><?= e($p['nombre']) ?></strong><span class="mono"><?= e($p['codigo']) ?></span></div>
    </div>
  </td>
  <td data-label="Categoría"><span class="chip"><?= e($p['categoria']) ?></span></td>
  <td class="num" data-label="Precio"><?= e(moneda((float)$p['precio'])) ?></td>
  <td data-label="Stock">
    <div class="stock-celda">
      <?php if ($ajustar): ?>
        <div class="ajuste">
          <button type="button" class="ajuste-btn" data-ajuste="-1" aria-label="Restar una unidad de <?= e($p['nombre']) ?>"<?= (int)$p['stock'] === 0 ? ' disabled' : '' ?>><?= ico('menos') ?></button>
          <span class="ajuste-valor" data-stock><?= (int)$p['stock'] ?></span>
          <button type="button" class="ajuste-btn" data-ajuste="1" aria-label="Sumar una unidad a <?= e($p['nombre']) ?>"><?= ico('mas') ?></button>
        </div>
      <?php else: ?>
        <span class="ajuste-valor" data-stock><?= (int)$p['stock'] ?></span>
      <?php endif; ?>
      <span class="barra-stock barra-<?= e($clave) ?>"><b style="--pct:<?= round($pct, 3) ?>"></b></span>
      <span class="stock-min">Mínimo <?= $min ?></span>
    </div>
  </td>
  <td data-label="Estado"><span class="estado estado-<?= e($clave) ?>"><?= ico($icono) ?><?= e($texto) ?></span></td>
</tr>
<?php return trim(ob_get_clean());
}

// Productos filtrados. $f: q, categoria (id), estado ('', 'reponer', 'sin')
function consultar_productos(PDO $pdo, array $f): array {
    $donde = [];
    $par = [];
    if (($f['q'] ?? '') !== '') {
        $donde[] = '(p.nombre LIKE ? OR p.codigo LIKE ?)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        array_push($par, $like, $like);
    }
    if (($f['categoria'] ?? 0) > 0) { $donde[] = 'p.categoria_id = ?'; $par[] = (int)$f['categoria']; }
    if (($f['estado'] ?? '') === 'reponer') $donde[] = 'p.stock <= p.stock_minimo';
    if (($f['estado'] ?? '') === 'sin')     $donde[] = 'p.stock = 0';
    $sql = 'SELECT p.*, c.nombre AS categoria FROM productos p JOIN categorias c ON c.id = p.categoria_id'
         . ($donde ? ' WHERE ' . implode(' AND ', $donde) : '') . ' ORDER BY p.nombre';
    $st = $pdo->prepare($sql);
    $st->execute($par);
    return $st->fetchAll();
}
