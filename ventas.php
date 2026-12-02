<?php
require_once 'includes/verificar_sesion.php';
require_once 'includes/ventas_vistas.php';
requerir_permiso('empleado');

$acciones = puede('encargado');
$f = [
    'q'       => trim($_GET['q'] ?? ''),
    'estado'  => in_array($_GET['estado'] ?? '', ['pendiente', 'entregado', 'cancelado'], true) ? $_GET['estado'] : '',
    'periodo' => in_array($_GET['periodo'] ?? '', ['hoy', '7d', 'mes'], true) ? $_GET['periodo'] : '',
];

$ventas = consultar_ventas($pdo, $f);
$total = (int)$pdo->query('SELECT COUNT(*) FROM ventas')->fetchColumn();
$filas = '';
foreach ($ventas as $v) $filas .= fila_venta($v, $acciones) . "\n";

// Pedido de app.js (filtros sin recargar la página)
if (es_fetch()) {
    json_salida(['html' => $filas, 'cantidad' => count($ventas), 'total' => $total]);
}

inicio_pagina('Ventas', 'ventas');
?>
<div class="encabezado">
  <div>
    <p class="encabezado-pre">Comercial</p>
    <h1>Ventas</h1>
    <p class="encabezado-sub"><?= $acciones ? 'Consultá los pedidos y marcalos como entregados o cancelados. Al cancelar, el stock vuelve al inventario.' : 'Consultá los pedidos registrados.' ?></p>
  </div>
  <a class="btn btn-acento" href="venta_nueva.php"><?= ico('mas') ?>Nueva venta</a>
</div>

<section class="tarjeta tarjeta-tabla">
  <form class="filtros filtros-3" data-filtros action="ventas.php" method="GET" role="search">
    <div class="buscador">
      <?= ico('buscar') ?>
      <input type="search" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="Buscar por cliente, vendedor o N°  ( / )" data-atajo aria-label="Buscar ventas">
    </div>
    <select class="form-select" name="periodo" aria-label="Período">
      <option value="">Todo el período</option>
      <option value="hoy"<?= $f['periodo'] === 'hoy' ? ' selected' : '' ?>>Hoy</option>
      <option value="7d"<?= $f['periodo'] === '7d' ? ' selected' : '' ?>>Últimos 7 días</option>
      <option value="mes"<?= $f['periodo'] === 'mes' ? ' selected' : '' ?>>Este mes</option>
    </select>
    <div class="segmentado" role="radiogroup" aria-label="Estado de la venta">
      <label><input type="radio" name="estado" value=""<?= $f['estado'] === '' ? ' checked' : '' ?>><span>Todas</span></label>
      <label><input type="radio" name="estado" value="pendiente"<?= $f['estado'] === 'pendiente' ? ' checked' : '' ?>><span>Pendientes</span></label>
      <label><input type="radio" name="estado" value="entregado"<?= $f['estado'] === 'entregado' ? ' checked' : '' ?>><span>Entregadas</span></label>
      <label><input type="radio" name="estado" value="cancelado"<?= $f['estado'] === 'cancelado' ? ' checked' : '' ?>><span>Canceladas</span></label>
    </div>
  </form>

  <p class="conteo" data-conteo><?= count($ventas) ?> de <?= $total ?> ventas</p>

  <div class="tabla-envoltura" data-envoltura<?= $ventas ? '' : ' hidden' ?>>
    <table class="tabla">
      <thead><tr><th>Cliente</th><th>Vendedor</th><th>Fecha</th><th class="num">Total</th><th>Estado</th><?= $acciones ? '<th class="text-end">Acciones</th>' : '' ?></tr></thead>
      <tbody data-cuerpo><?= $filas ?></tbody>
    </table>
  </div>

  <div class="vacio" data-vacio<?= $ventas ? ' hidden' : '' ?>>
    <span class="vacio-icono"><?= ico('buscar') ?></span>
    <strong>No encontramos ventas</strong>
    <p>Probá con otra búsqueda o quitá los filtros.</p>
  </div>
</section>
<?php fin_pagina();
