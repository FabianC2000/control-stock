<?php
require_once 'includes/verificar_sesion.php';
require_once 'includes/vistas.php';
requerir_permiso('empleado');

$ajustar = puede('encargado');
$estados = ['', 'reponer', 'sin'];
$f = [
    'q'         => trim($_GET['q'] ?? ''),
    'categoria' => (int)($_GET['categoria'] ?? 0),
    'estado'    => in_array($_GET['estado'] ?? '', $estados, true) ? ($_GET['estado'] ?? '') : '',
];

$productos = consultar_productos($pdo, $f);
$total = (int)$pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn();
$filas = '';
foreach ($productos as $p) $filas .= fila_producto($p, $ajustar) . "\n";

// Pedido de app.js (filtros sin recargar la página)
if (es_fetch()) {
    json_salida(['html' => $filas, 'cantidad' => count($productos), 'total' => $total]);
}

$categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
inicio_pagina('Productos', 'productos');
?>
<div class="encabezado">
  <div>
    <p class="encabezado-pre">Inventario</p>
    <h1>Productos</h1>
    <p class="encabezado-sub"><?= $ajustar ? 'Consultá el catálogo y ajustá el stock con los botones − y +.' : 'Consultá el catálogo, los precios y el stock disponible.' ?></p>
  </div>
</div>

<section class="tarjeta tarjeta-tabla">
  <form class="filtros filtros-3" data-filtros action="productos.php" method="GET" role="search">
    <div class="buscador">
      <?= ico('buscar') ?>
      <input type="search" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="Buscar por nombre o código  ( / )" data-atajo aria-label="Buscar productos">
    </div>
    <select class="form-select" name="categoria" aria-label="Categoría">
      <option value="">Todas las categorías</option>
      <?php foreach ($categorias as $c): ?>
        <option value="<?= (int)$c['id'] ?>"<?= $f['categoria'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="segmentado" role="radiogroup" aria-label="Estado del stock">
      <label><input type="radio" name="estado" value=""<?= $f['estado'] === '' ? ' checked' : '' ?>><span>Todos</span></label>
      <label><input type="radio" name="estado" value="reponer"<?= $f['estado'] === 'reponer' ? ' checked' : '' ?>><span>Para reponer</span></label>
      <label><input type="radio" name="estado" value="sin"<?= $f['estado'] === 'sin' ? ' checked' : '' ?>><span>Sin stock</span></label>
    </div>
  </form>

  <p class="conteo" data-conteo><?= count($productos) ?> de <?= $total ?> productos</p>

  <div class="tabla-envoltura" data-envoltura<?= $productos ? '' : ' hidden' ?>>
    <table class="tabla">
      <thead><tr><th>Producto</th><th>Categoría</th><th class="num">Precio</th><th>Stock</th><th>Estado</th></tr></thead>
      <tbody data-cuerpo><?= $filas ?></tbody>
    </table>
  </div>

  <div class="vacio" data-vacio<?= $productos ? ' hidden' : '' ?>>
    <span class="vacio-icono"><?= ico('buscar') ?></span>
    <strong>No encontramos productos</strong>
    <p>Probá con otra búsqueda o quitá los filtros.</p>
  </div>
</section>
<?php fin_pagina();
