<?php
require_once 'includes/verificar_sesion.php';
requerir_login();

const ETIQUETAS_TIPO = ['mensaje' => 'Mensaje', 'venta' => 'Venta', 'stock' => 'Stock', 'sistema' => 'Sistema'];

// Un renglón del historial. El mismo molde sirve para las notificaciones que llegan en vivo (lo clona notificaciones.js)
function item_notificacion(array $n): string {
    ob_start(); ?>
<li class="notif" data-id="<?= (int)$n['id'] ?>" data-tipo="<?= e($n['tipo']) ?>" data-leida="<?= (int)$n['leida'] ?>">
  <span class="avatar notif-icono">
    <?php foreach (['mensaje' => 'mensaje', 'venta' => 'recibo', 'stock' => 'alerta', 'sistema' => 'info'] as $t => $i): ?><span data-i="<?= $t ?>"><?= ico($i) ?></span><?php endforeach; ?>
  </span>
  <div class="notif-cuerpo">
    <strong class="notif-titulo"><?= e($n['titulo']) ?></strong>
    <p class="notif-texto"><?= e($n['mensaje']) ?></p>
    <span class="notif-meta"><span class="chip notif-tipo"><?= e(ETIQUETAS_TIPO[$n['tipo']] ?? $n['tipo']) ?></span> <span class="notif-fecha"><?= e($n['fecha']) ?></span><span class="notif-de"><?= $n['emisor'] ? ' · de ' . e($n['emisor']) : '' ?></span></span>
  </div>
  <div class="notif-acciones">
    <a class="btn btn-sm btn-outline-secondary notif-ver" href="<?= e($n['url'] ?? '#') ?>"<?= empty($n['url']) ? ' hidden' : '' ?>>Ver</a>
    <button type="button" class="btn-icono" data-leer aria-label="Marcar como leída" title="Marcar como leída"><?= ico('tilde') ?></button>
  </div>
</li>
<?php return trim(ob_get_clean());
}

$st = $pdo->prepare("SELECT n.id, n.tipo, n.titulo, n.mensaje, n.url, n.leida, n.fecha, CONCAT(u.nombre, ' ', u.apellido) AS emisor
                     FROM notificaciones n LEFT JOIN usuarios u ON u.id = n.emisor_id
                     WHERE n.usuario_id = ? ORDER BY n.id DESC LIMIT 60");
$st->execute([$_SESSION['id']]);
$notifs = $st->fetchAll();
foreach ($notifs as &$n) $n['fecha'] = date('d/m/Y H:i', strtotime($n['fecha']));
unset($n);

$st = $pdo->prepare('SELECT id, nombre, apellido, rol FROM usuarios WHERE activo = 1 AND id <> ? ORDER BY nombre, apellido');
$st->execute([$_SESSION['id']]);
$personas = $st->fetchAll();

$sinLeer = no_leidas($pdo);
$molde = ['id' => 0, 'tipo' => 'sistema', 'titulo' => '', 'mensaje' => '', 'url' => null, 'leida' => 0, 'fecha' => '', 'emisor' => null];

inicio_pagina('Notificaciones', 'notificaciones');
?>
<div class="encabezado">
  <div>
    <p class="encabezado-pre">Tiempo real</p>
    <h1>Notificaciones</h1>
    <p class="encabezado-sub">Avisos de ventas, stock y mensajes de tu equipo. Llegan al instante, sin recargar la página.</p>
  </div>
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <span class="ws-estado" id="estadoWs" data-estado="conectando" role="status"><i></i><span>Conectando…</span></span>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="marcarTodas"><?= ico('dobletilde') ?>Marcar todas como leídas</button>
  </div>
</div>

<section class="grilla-panel">
  <article class="tarjeta tarjeta-grafico-grande">
    <div class="tarjeta-cabeza">
      <div><h2>Historial</h2><p id="resumenNotif"><?= count($notifs) ?> notificaciones · <?= $sinLeer ?> sin leer</p></div>
      <div class="segmentado" role="group" aria-label="Mostrar">
        <button type="button" class="activo" data-filtro="todas" aria-pressed="true">Todas</button>
        <button type="button" data-filtro="no_leidas" aria-pressed="false">Sin leer</button>
      </div>
    </div>
    <ul class="notif-lista" id="lista"><?php foreach ($notifs as $n) echo item_notificacion($n), "\n"; ?></ul>
    <div class="vacio" id="vacioNotif"<?= $notifs ? ' hidden' : '' ?>>
      <span class="vacio-icono"><?= ico('campana') ?></span>
      <strong>No hay notificaciones</strong>
      <p>Cuando haya ventas, stock bajo o mensajes nuevos, vas a verlos acá.</p>
    </div>
  </article>

  <div class="d-grid gap-3 align-content-start">
    <article class="tarjeta">
      <div class="tarjeta-cabeza"><div><h2>Enviar mensaje</h2><p>Le llega al instante si está conectado</p></div></div>
      <form id="formMensaje" novalidate>
        <div class="mb-3">
          <label class="form-label" for="destinatario">Para</label>
          <select class="form-select" id="destinatario" required>
            <option value="">Elegí una persona…</option>
            <?php foreach ($personas as $p): ?>
              <option value="<?= (int)$p['id'] ?>"><?= e($p['nombre'] . ' ' . $p['apellido']) ?> · <?= e(ROLES[$p['rol']] ?? $p['rol']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="texto">Mensaje</label>
          <textarea class="form-control" id="texto" rows="3" maxlength="500" placeholder="Escribí tu mensaje…" required></textarea>
          <div class="notif-contador"><span id="contador">0</span> / 500</div>
        </div>
        <button type="submit" class="btn btn-acento w-100" id="enviarMsg" disabled><?= ico('enviar') ?>Enviar mensaje</button>
        <p class="texto-3 small mt-2 mb-0" id="ayudaEnvio">Esperando conexión con el servidor…</p>
      </form>
    </article>

    <article class="tarjeta">
      <div class="tarjeta-cabeza"><div><h2>En línea ahora</h2><p>Personas conectadas</p></div></div>
      <div class="notif-enlinea" id="enLinea" data-yo="<?= (int)$_SESSION['id'] ?>"><span class="texto-3">Conectando…</span></div>
    </article>
  </div>
</section>

<template id="plantillaNotif"><?= item_notificacion($molde) ?></template>
<?php fin_pagina(['notificaciones.js']);
