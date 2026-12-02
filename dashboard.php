<?php
require_once 'includes/verificar_sesion.php';
require_once 'includes/vistas.php';
requerir_login();

$rol = $_SESSION['rol'];
$verDatos = puede('empleado');
$datosPanel = ['categorias' => ['etiquetas' => [], 'valor' => [], 'unidades' => []]];

if ($verDatos) {
    $k = $pdo->query('SELECT COUNT(*) AS productos, COALESCE(SUM(stock), 0) AS unidades,
                             COALESCE(SUM(stock <= stock_minimo), 0) AS reponer,
                             COALESCE(SUM(precio * stock), 0) AS valor FROM productos')->fetch();
    $cats = $pdo->query('SELECT c.nombre, COALESCE(SUM(p.precio * p.stock), 0) AS valor, COALESCE(SUM(p.stock), 0) AS unidades
                         FROM categorias c JOIN productos p ON p.categoria_id = c.id
                         GROUP BY c.id, c.nombre ORDER BY valor DESC')->fetchAll();
    foreach ($cats as $c) {
        $datosPanel['categorias']['etiquetas'][] = $c['nombre'];
        $datosPanel['categorias']['valor'][]     = (float)$c['valor'];
        $datosPanel['categorias']['unidades'][]  = (int)$c['unidades'];
    }
    $reponer = $pdo->query('SELECT p.*, c.nombre AS categoria FROM productos p JOIN categorias c ON c.id = p.categoria_id
                            WHERE p.stock <= p.stock_minimo ORDER BY (p.stock - p.stock_minimo), p.nombre LIMIT 5')->fetchAll();
}

$matriz = [
    ['Ver productos y stock',        'empleado'],
    ['Ajustar el stock (+1 / −1)',   'encargado'],
    ['Gestionar usuarios y roles',   'admin'],
];
$nombreCompleto = trim($_SESSION['nombre'] . ' ' . $_SESSION['apellido']);

inicio_pagina('Panel', 'panel');
?>
<div class="encabezado">
  <div>
    <p class="encabezado-pre">Panel</p>
    <h1>Hola, <?= e($_SESSION['nombre']) ?></h1>
    <p class="encabezado-sub">Tu rol es <b><?= e(ROLES[$rol]) ?></b>. Estas son las secciones y datos a los que podés acceder.</p>
  </div>
</div>

<?php if (!$verDatos): ?>
  <div class="alerta alerta-info" role="status"><?= ico('info') ?><div>Tu cuenta tiene acceso limitado. Pedile al administrador que te asigne un rol para ver los productos del sistema.</div></div>
<?php else: ?>
<section class="kpis" aria-label="Indicadores">
  <article class="kpi">
    <div class="kpi-cabeza"><span>Productos</span><span class="kpi-icono"><?= ico('caja') ?></span></div>
    <strong class="kpi-valor" data-contar="<?= (int)$k['productos'] ?>"><?= (int)$k['productos'] ?></strong>
    <div class="kpi-pie"><em>en el catálogo</em></div>
  </article>
  <article class="kpi">
    <div class="kpi-cabeza"><span>Unidades en stock</span><span class="kpi-icono"><?= ico('capas') ?></span></div>
    <strong class="kpi-valor" data-contar="<?= (int)$k['unidades'] ?>"><?= number_format((int)$k['unidades'], 0, ',', '.') ?></strong>
    <div class="kpi-pie"><em>sumando todos los productos</em></div>
  </article>
  <a class="kpi kpi-alerta" href="productos.php?estado=reponer">
    <div class="kpi-cabeza"><span>Para reponer</span><span class="kpi-icono"><?= ico('alerta') ?></span></div>
    <strong class="kpi-valor" data-contar="<?= (int)$k['reponer'] ?>"><?= (int)$k['reponer'] ?></strong>
    <div class="kpi-pie"><em>con stock en el mínimo o debajo</em><?= ico('ir') ?></div>
  </a>
  <article class="kpi kpi-destacado">
    <div class="kpi-cabeza"><span>Valor del inventario</span><span class="kpi-icono"><?= ico('cartera') ?></span></div>
    <strong class="kpi-valor" data-contar="<?= (int)round((float)$k['valor']) ?>" data-formato="pesos">$ <?= number_format((float)$k['valor'], 0, ',', '.') ?></strong>
    <div class="kpi-pie"><em>precio × stock</em></div>
  </article>
</section>

<section class="grilla-panel">
  <article class="tarjeta tarjeta-grafico-grande">
    <div class="tarjeta-cabeza">
      <div><h2>Inventario por categoría</h2><p>Dónde está concentrado el stock</p></div>
      <div class="segmentado" role="group" aria-label="Ver en">
        <button type="button" class="activo" data-serie="valor" aria-pressed="true">Pesos</button>
        <button type="button" data-serie="unidades" aria-pressed="false">Unidades</button>
      </div>
    </div>
    <div class="grafico"><canvas id="graficoCategorias" role="img" aria-label="Gráfico de barras del inventario por categoría"></canvas></div>
  </article>

  <article class="tarjeta">
    <div class="tarjeta-cabeza"><div><h2>Reponer pronto</h2><p>Los 5 más urgentes</p></div></div>
    <?php if (!$reponer): ?>
      <p class="texto-3 mb-0">No hay productos por debajo del mínimo.</p>
    <?php else: ?>
      <ul class="lista-stock">
        <?php foreach ($reponer as $p): [$clave, $texto, $icono] = estado_stock((int)$p['stock'], (int)$p['stock_minimo']);
              $pct = $p['stock_minimo'] > 0 ? min(1, $p['stock'] / ($p['stock_minimo'] * 3)) : 0; ?>
          <li>
            <div class="lista-stock-texto"><strong class="texto-cortado"><?= e($p['nombre']) ?></strong><span class="mono"><?= e($p['codigo']) ?></span></div>
            <div class="lista-stock-dato">
              <span class="estado estado-<?= e($clave) ?>"><?= ico($icono) ?><?= (int)$p['stock'] ?> / <?= (int)$p['stock_minimo'] ?></span>
              <span class="barra-stock barra-<?= e($clave) ?>"><b style="--pct:<?= round($pct, 3) ?>"></b></span>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </article>
</section>
<?php endif; ?>

<section class="grilla-panel mt-4">
  <article class="tarjeta tarjeta-grafico-grande">
    <div class="tarjeta-cabeza"><div><h2>Permisos por rol</h2><p>Qué puede hacer cada tipo de cuenta</p></div></div>
    <div class="tabla-envoltura">
      <table class="tabla tabla-permisos">
        <thead><tr><th>Permiso</th><?php foreach (ROLES as $nombre): ?><th class="text-center"><?= e($nombre) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($matriz as [$texto, $permiso]): ?>
            <tr>
              <td><?= e($texto) ?></td>
              <?php foreach (ROLES as $clave => $nombre): ?>
                <td class="text-center" data-label="<?= e($nombre) ?>">
                  <?= in_array($permiso, PERMISOS[$clave], true) ? '<span class="estado estado-ok">' . ico('ok') . 'Sí</span>' : '<span class="texto-3">—</span>' ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </article>

  <article class="tarjeta">
    <div class="tarjeta-cabeza"><div><h2>Tu cuenta</h2><p>Sesión actual</p></div></div>
    <dl class="datos">
      <div><dt>Nombre</dt><dd><?= e($nombreCompleto) ?></dd></div>
      <div><dt>Correo</dt><dd><?= e($_SESSION['email']) ?></dd></div>
      <div><dt>Rol</dt><dd><span class="rol rol-<?= e($rol) ?>"><?= e(ROLES[$rol]) ?></span></dd></div>
      <div><dt>Cierre automático</dt><dd>30 min sin actividad</dd></div>
    </dl>
  </article>
</section>

<?php if ($verDatos): ?>
<script type="application/json" id="datosPanel"><?= json_encode($datosPanel, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif;
fin_pagina($verDatos ? ['chart.umd.min.js', 'panel_stock.js'] : []);
