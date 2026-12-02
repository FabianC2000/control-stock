<?php
require_once 'includes/verificar_sesion.php';
require_once 'includes/notificar.php';
requerir_permiso('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    if (!csrf_valido()) {
        flash('error', 'Solicitud no válida.');
    } elseif ($id === (int)$_SESSION['id']) {
        flash('error', 'No podés modificar tu propia cuenta desde este panel.');
    } elseif ($accion === 'rol') {
        $rol = $_POST['rol'] ?? '';
        if (!array_key_exists($rol, ROLES)) {
            flash('error', 'Rol no válido.');
        } else {
            $pdo->prepare('UPDATE usuarios SET rol = ? WHERE id = ?')->execute([$rol, $id]);
            flash('ok', 'Rol actualizado correctamente.');
            notificar_usuarios($pdo, [$id], 'sistema', 'Tu rol cambió', 'Ahora tu rol es ' . ROLES[$rol] . '. Actualizá la página para ver tus nuevos accesos.', 'dashboard.php', (int)$_SESSION['id']);
        }
    } elseif ($accion === 'estado') {
        $pdo->prepare('UPDATE usuarios SET activo = 1 - activo WHERE id = ?')->execute([$id]);
        flash('ok', 'Estado de la cuenta actualizado.');
    }
    header('Location: usuarios.php');
    exit;
}

$usuarios = $pdo->query('SELECT id, nombre, apellido, email, rol, activo, ultimo_acceso FROM usuarios ORDER BY id')->fetchAll();

inicio_pagina('Usuarios', 'usuarios');
?>
<div class="encabezado">
  <div>
    <p class="encabezado-pre">Administración</p>
    <h1>Usuarios</h1>
    <p class="encabezado-sub">Asigná roles y activá o desactivá cuentas. Los cambios se aplican en el próximo pedido de cada usuario.</p>
  </div>
</div>

<section class="tarjeta tarjeta-tabla">
  <p class="conteo"><?= count($usuarios) ?> usuarios</p>
  <div class="tabla-envoltura">
    <table class="tabla">
      <thead><tr><th>Usuario</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th class="text-end">Acciones</th></tr></thead>
      <tbody>
      <?php foreach ($usuarios as $u): $yo = (int)$u['id'] === (int)$_SESSION['id']; ?>
        <tr>
          <td>
            <div class="celda-principal">
              <span class="avatar"><?= e(iniciales($u['nombre'], $u['apellido'])) ?></span>
              <div class="min-w-0">
                <strong class="texto-cortado"><?= e($u['nombre'] . ' ' . $u['apellido']) ?><?= $yo ? ' <em class="vos">(vos)</em>' : '' ?></strong>
                <span><?= e($u['email']) ?></span>
              </div>
            </div>
          </td>
          <td data-label="Rol">
            <form method="POST" action="usuarios.php" class="select-rol">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="accion" value="rol">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <select name="rol" class="form-select" aria-label="Rol de <?= e($u['nombre']) ?>"<?= $yo ? ' disabled' : '' ?>>
                <?php foreach (ROLES as $clave => $nombre): ?>
                  <option value="<?= e($clave) ?>"<?= $u['rol'] === $clave ? ' selected' : '' ?>><?= e($nombre) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-sm btn-acento"<?= $yo ? ' disabled' : '' ?>>Guardar</button>
            </form>
          </td>
          <td data-label="Estado">
            <?php if ($u['activo']): ?><span class="estado estado-ok"><?= ico('ok') ?>Activo</span>
            <?php else: ?><span class="estado estado-sin"><?= ico('error') ?>Desactivado</span><?php endif; ?>
          </td>
          <td class="texto-3" data-label="Último acceso"><?= $u['ultimo_acceso'] ? e(date('d/m/Y H:i', strtotime($u['ultimo_acceso']))) : '—' ?></td>
          <td class="text-end" data-label="Acciones">
            <form method="POST" action="usuarios.php" class="d-inline">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="accion" value="estado">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-secondary"<?= $yo ? ' disabled' : '' ?>><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php fin_pagina();
