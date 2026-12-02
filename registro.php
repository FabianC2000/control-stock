<?php
require_once 'includes/funciones.php';

if (logueado()) { header('Location: dashboard.php'); exit; }

$errores = [];
$d = ['nombre' => '', 'apellido' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        $errores['general'] = 'Solicitud no válida. Recargá la página e intentá de nuevo.';
    } else {
        $d['nombre']   = trim($_POST['nombre'] ?? '');
        $d['apellido'] = trim($_POST['apellido'] ?? '');
        $d['email']    = trim($_POST['email'] ?? '');
        $pass          = $_POST['password'] ?? '';
        $conf          = $_POST['confirmar'] ?? '';

        // Mismas reglas que valida app.js en el navegador
        $letras = "/^[\\p{L}' -]{2,60}$/u";
        if (!preg_match($letras, $d['nombre']))   $errores['nombre']   = 'Usá solo letras (entre 2 y 60).';
        if (!preg_match($letras, $d['apellido'])) $errores['apellido'] = 'Usá solo letras (entre 2 y 60).';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 100) {
            $errores['email'] = 'El correo no es válido. Ejemplo: nombre@mail.com';
        }

        $falta = [];
        if (strlen($pass) < 8)                    $falta[] = '8 caracteres';
        if (!preg_match('/\p{Lu}/u', $pass))      $falta[] = 'una mayúscula';
        if (!preg_match('/\d/', $pass))           $falta[] = 'un número';
        if (preg_match('/\s/', $pass))            $errores['password'] = 'No uses espacios.';
        elseif ($falta)                           $errores['password'] = 'Le falta: ' . implode(', ', $falta) . '.';

        if ($pass !== $conf) $errores['confirmar'] = 'Las contraseñas no coinciden.';
        if (empty($_POST['normas'])) $errores['normas'] = 'Tenés que aceptar las normas de uso.';

        if (!isset($errores['email'])) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE email = ?');
            $st->execute([$d['email']]);
            if ($st->fetchColumn() > 0) $errores['email'] = 'Ya hay una cuenta con ese correo.';
        }

        if (!$errores) {
            try {
                // El rol por defecto es el más restringido; el administrador lo puede cambiar
                $st = $pdo->prepare('INSERT INTO usuarios (nombre, apellido, email, password, rol) VALUES (?, ?, ?, ?, ?)');
                $st->execute([$d['nombre'], $d['apellido'], $d['email'], password_hash($pass, PASSWORD_BCRYPT), 'invitado']);
                flash('ok', 'Cuenta creada con éxito. Ya podés iniciar sesión.');
                header('Location: login.php');
                exit;
            } catch (PDOException $ex) {
                $errores['general'] = 'No se pudo crear la cuenta. Intentá de nuevo.';
            }
        }
    }
}

// Ayudas para dibujar cada campo con su error (si el servidor devolvió alguno)
$inv = fn($k) => isset($errores[$k]) ? ' is-invalid' : '';
$err = function (string $k) use ($errores): string {
    return isset($errores[$k])
        ? '<div class="mensaje-error visible" id="error-' . $k . '">' . ico('error') . '<span>' . e($errores[$k]) . '</span></div>'
        : '<div class="mensaje-error" id="error-' . $k . '"></div>';
};

inicio_acceso('Crear cuenta');
?>
    <h1>Crear cuenta</h1>
    <p class="acceso-sub">Las cuentas nuevas empiezan con el rol <b>Invitado</b>.</p>

    <?php if ($errores): ?>
      <div class="alerta alerta-error" id="resumenErrores" role="alert" tabindex="-1">
        <?= ico('error') ?>
        <div>
          <?php if (isset($errores['general'])): ?><?= e($errores['general']) ?>
          <?php else: ?><strong>Revisá estos datos:</strong>
            <ul class="mb-0"><?php foreach ($errores as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <form method="POST" id="formEntidad" action="registro.php" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label class="form-label" for="nombre">Nombre</label>
          <input type="text" class="form-control<?= $inv('nombre') ?>" id="nombre" name="nombre" value="<?= e($d['nombre']) ?>" data-regla="letras" autocomplete="given-name" required>
          <?= $err('nombre') ?>
        </div>
        <div class="col-sm-6">
          <label class="form-label" for="apellido">Apellido</label>
          <input type="text" class="form-control<?= $inv('apellido') ?>" id="apellido" name="apellido" value="<?= e($d['apellido']) ?>" data-regla="letras" autocomplete="family-name" required>
          <?= $err('apellido') ?>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="email">Correo electrónico</label>
        <input type="email" class="form-control<?= $inv('email') ?>" id="email" name="email" value="<?= e($d['email']) ?>" data-regla="email" data-verificar="usuarios:email" autocomplete="email" required>
        <?= $err('email') ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Contraseña</label>
        <div class="campo-clave">
          <input type="password" class="form-control<?= $inv('password') ?>" id="password" name="password" data-regla="clave" autocomplete="new-password" required>
          <button type="button" class="ver-clave" data-ver-clave="password" aria-label="Mostrar contraseña" aria-pressed="false"><?= ico('ojo') ?></button>
        </div>
        <div class="medidor mt-2" id="medidorClave" hidden data-nivel="1"><i><b></b></i><span></span></div>
        <?= $err('password') ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="confirmar">Repetir contraseña</label>
        <input type="password" class="form-control<?= $inv('confirmar') ?>" id="confirmar" name="confirmar" data-regla="confirmar" autocomplete="new-password" required>
        <?= $err('confirmar') ?>
      </div>
      <div class="mb-3">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="normas" name="normas" value="1" data-regla="marcado">
          <label class="form-check-label" for="normas">Acepto las normas de uso del sistema.</label>
        </div>
        <?= $err('normas') ?>
      </div>
      <button type="submit" class="btn btn-acento w-100" data-texto-envio="Creando cuenta…">Crear cuenta</button>
    </form>

    <p class="acceso-pie">¿Ya tenés cuenta? <a href="login.php">Iniciá sesión</a></p>
<?php fin_acceso();
