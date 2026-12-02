<?php
require_once 'includes/verificar_sesion.php';
require_once 'includes/vistas.php';
require_once 'includes/ventas_vistas.php';
requerir_permiso('encargado');

// ---- Indicadores (consultas dinámicas a la base) ----
$hoy = $pdo->query("SELECT COALESCE(SUM(total), 0) AS t, COUNT(*) AS c FROM ventas WHERE estado <> 'cancelado' AND DATE(fecha) = CURDATE()")->fetch();
$mes = $pdo->query("SELECT COALESCE(SUM(total), 0) AS t, COUNT(*) AS c FROM ventas WHERE estado <> 'cancelado' AND DATE_FORMAT(fecha, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')")->fetch();
$pendientes = (int)$pdo->query("SELECT COUNT(*) FROM ventas WHERE estado = 'pendiente'")->fetchColumn();
$reponer = (int)$pdo->query('SELECT COUNT(*) FROM productos WHERE stock <= stock_minimo')->fetchColumn();

// ---- Ventas de los últimos 6 meses ----
$nombresMes = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$inicio = (new DateTime('first day of this month'))->modify('-5 months');
$porMes = [];
for ($i = 0; $i < 6; $i++) {
    $d = (clone $inicio)->modify("+$i months");
    $porMes[$d->format('Y-m')] = ['etiqueta' => $nombresMes[(int)$d->format('n') - 1], 'total' => 0.0, 'cantidad' => 0];
}
$st = $pdo->prepare("SELECT DATE_FORMAT(fecha, '%Y-%m') AS ym, SUM(total) AS t, COUNT(*) AS c FROM ventas
                     WHERE estado <> 'cancelado' AND fecha >= ? GROUP BY ym");
$st->execute([$inicio->format('Y-m-d')]);
foreach ($st->fetchAll() as $r) {
    if (isset($porMes[$r['ym']])) { $porMes[$r['ym']]['total'] = (float)$r['t']; $porMes[$r['ym']]['cantidad'] = (int)$r['c']; }
}

// ---- Ventas por categoría (mismo período) ----
$st = $pdo->prepare("SELECT c.nombre, SUM(i.cantidad * i.precio_unitario) AS t
                     FROM venta_items i JOIN ventas v ON v.id = i.venta_id
                     JOIN productos p ON p.id = i.producto_id JOIN categorias c ON c.id = p.categoria_id
                     WHERE v.estado <> 'cancelado' AND v.fecha >= ? GROUP BY c.id, c.nombre ORDER BY t DESC");
$st->execute([$inicio->format('Y-m-d')]);
$cats = $st->fetchAll();

$datosPanel = [
    'meses' => [
        'etiquetas' => array_column($porMes, 'etiqueta'),
        'totales'   => array_column($porMes, 'total'),
        'cantidades'=> array_column($porMes, 'cantidad'),
    ],
    'categorias' => [
        'etiquetas' => array_column($cats, 'nombre'),
        'totales'   => array_map('floatval', array_column($cats, 't')),
    ],
];

// ---- Listas ----
$ultimas = $pdo->query("SELECT v.*, u.nombre AS vend_nombre, u.apellido AS vend_apellido FROM ventas v
                        JOIN usuarios u ON u.id = v.usuario_id ORDER BY v.fecha DESC, v.id DESC LIMIT 6")->fetchAll();
$masVendidos = $pdo->query("SELECT p.nombre, p.codigo, SUM(i.cantidad) AS unidades
                            FROM venta_items i JOIN ventas v ON v.id = i.venta_id JOIN productos p ON p.id = i.producto_id
                            WHERE v.estado <> 'cancelado' AND v.fecha >= NOW() - INTERVAL 30 DAY
                            GROUP BY p.id, p.nombre, p.codigo ORDER BY unidades DESC LIMIT 5")->fetchAll();
$maxUn = $masVendidos ? max(array_column($masVendidos, 'unidades')) : 1;

inicio_pagina('Dashboard de ventas', 'dashboard_ventas');
?>
<div class="encabezado">
  <div>
    <p class="encabezado-pre">Dashboard administrativo</p>
    <h1>Ventas y stock</h1>
    <p class="encabezado-sub">Indicadores calculados en vivo desde la base de datos de MySQL.</p>
  </div>
  <a class="btn btn-acento" href="venta_nueva.php"><?= ico('mas') ?>Nueva venta</a>
</div>

<section class="kpis" aria-label="Indicadores">
  <article class="kpi">
    <div class="kpi-cabeza"><span>Ventas de hoy</span><span class="kpi-icono"><?= ico('recibo') ?></span></div>
    <strong class="kpi-valor" data-contar="<?= (int)round((float)$hoy['t']) ?>" data-formato="pesos">$ <?= number_format((float)$hoy['t'], 0, ',', '.') ?></strong>
    <div class="kpi-pie"><em><?= (int)$hoy['c'] ?> <?= (int)$hoy['c'] === 1 ? 'venta' : 'ventas' ?> registradas</em></div>
  </article>
  <article class="kpi kpi-destacado">
    <div class="kpi-cabeza"><span>Ventas del mes</span><span class="kpi-icono"><?= ico('cartera') ?></span></div>
    <strong class="kpi-valor" data-contar="<?= (int)round((float)$mes['t']) ?>" data-formato="pesos">$ <?= number_format((float)$mes['t'], 0, ',', '.') ?></strong>
    <div class="kpi-pie"><em><?= (int)$mes['c'] ?> <?= (int)$mes['c'] === 1 ? 'venta' : 'ventas' ?> en el mes</em></div>
  </article>
  <a class="kpi kpi-alerta" href="ventas.php?estado=pendiente">
    <div class="kpi-cabeza"><span>Pedidos pendientes</span><span class="kpi-icono"><?= ico('reloj') ?></span></div>
    <strong class="kpi-valor" data-contar="<?= $pendientes ?>"><?= $pendientes ?></strong>
    <div class="kpi-pie"><em>esperando entrega</em><?= ico('ir') ?></div>
  </a>
  <a class="kpi kpi-alerta" href="productos.php?estado=reponer">
    <div class="kpi-cabeza"><span>Para reponer</span><span class="kpi-icono"><?= ico('alerta') ?></span></div>
    <strong class="kpi-valor" data-contar="<?= $reponer ?>"><?= $reponer ?></strong>
    <div class="kpi-pie"><em>stock en el mínimo o debajo</em><?= ico('ir') ?></div>
  </a>
</section>

<section class="grilla-panel">
  <article class="tarjeta tarjeta-grafico-grande">
    <div class="tarjeta-cabeza">
      <div><h2>Ventas por mes</h2><p>Últimos 6 meses, sin contar las canceladas</p></div>
      <div class="segmentado" role="group" aria-label="Ver en">
        <button type="button" class="activo" data-serie="totales" aria-pressed="true">Pesos</button>
        <button type="button" data-serie="cantidades" aria-pressed="false">Cantidad</button>
      </div>
    </div>
    <div class="grafico"><canvas id="graficoMeses" role="img" aria-label="Gráfico de barras de ventas por mes"></canvas></div>
  </article>

  <article class="tarjeta">
    <div class="tarjeta-cabeza"><div><h2>Ventas por categoría</h2><p>Mismo período</p></div></div>
    <div class="grafico"><canvas id="graficoCategorias" role="img" aria-label="Gráfico de barras de ventas por categoría"></canvas></div>
  </article>
</section>

<section class="grilla-panel mt-4">
  <article class="tarjeta tarjeta-ancha">
    <div class="tarjeta-cabeza"><div><h2>Últimas ventas</h2><p>Los 6 pedidos más recientes</p></div><a class="btn btn-sm btn-outline-secondary" href="ventas.php">Ver todas</a></div>
    <?php if (!$ultimas): ?>
      <p class="texto-3 mb-0">Todavía no hay ventas registradas.</p>
    <?php else: ?>
      <ul class="lista-ventas">
        <?php foreach ($ultimas as $v): ?>
          <li>
            <span class="avatar"><?= e(mb_strtoupper(mb_substr($v['cliente'], 0, 2))) ?></span>
            <div class="min-w-0">
              <strong class="texto-cortado"><?= e($v['cliente']) ?></strong>
              <span><?= e($v['vend_nombre']) ?> · <?= e(date('d/m H:i', strtotime($v['fecha']))) ?> · <?= e(estado_venta($v['estado'])[1]) ?></span>
            </div>
            <a class="monto" href="ventas.php?q=<?= e(numero_venta((int)$v['id'])) ?>"><?= e(moneda((float)$v['total'])) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </article>

  <article class="tarjeta">
    <div class="tarjeta-cabeza"><div><h2>Más vendidos</h2><p>Últimos 30 días, en unidades</p></div></div>
    <?php if (!$masVendidos): ?>
      <p class="texto-3 mb-0">Sin ventas en los últimos 30 días.</p>
    <?php else: ?>
      <ul class="lista-stock">
        <?php foreach ($masVendidos as $p): ?>
          <li>
            <div class="lista-stock-texto"><strong class="texto-cortado"><?= e($p['nombre']) ?></strong><span class="mono"><?= e($p['codigo']) ?></span></div>
            <div class="lista-stock-dato">
              <span class="estado estado-ok"><?= (int)$p['unidades'] ?> un.</span>
              <span class="barra-stock barra-ok"><b style="--pct:<?= round($p['unidades'] / $maxUn, 3) ?>"></b></span>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </article>
</section>

<script type="application/json" id="datosPanel"><?= json_encode($datosPanel, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php fin_pagina(['chart.umd.min.js', 'panel.js']);
