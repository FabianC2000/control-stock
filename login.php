<?php
require_once 'includes/funciones.php';

if (logueado()) { header('Location: dashboard.php'); exit; }

const MAX_INTENTOS = 5;
const BLOQUEO_SEG  = 300;
// Hash de relleno: se verifica siempre una contraseña para que el tiempo de respuesta no revele si el correo existe
const HASH_FALSO = '$2y$10$kEawvYZsekCAmwo0KTtp.eEg3I.8Eyultm3gZN5txFxvjust4Lfpm';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!csrf_valido()) {
        $error = 'Solicitud no válida. Recargá la página e intentá de nuevo.';
    } elseif (($_SESSION['bloqueo_hasta'] ?? 0) > time()) {
        $resta = (int)ceil(($_SESSION['bloqueo_hasta'] - time()) / 60);
        $error = "Demasiados intentos fallidos. Probá de nuevo en $resta minuto(s).";
    } elseif ($email === '' || $pass === '') {
        $error = 'Completá el correo y la contraseña.';
    } else {
        $st = $pdo->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $u = $st->fetch();

        $correcta = password_verify($pass, $u['password'] ?? HASH_FALSO);
        if ($u && $correcta && (int)$u['activo'] === 1) {
            session_regenerate_id(true); // evita la fijación de sesión
            $_SESSION = [
                'id' => (int)$u['id'], 'nombre' => $u['nombre'], 'apellido' => $u['apellido'],
                'email' => $u['email'], 'rol' => $u['rol'], 'ultima' => time(),
                'csrf' => bin2hex(random_bytes(32)),
            ];
            $pdo->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?')->execute([$u['id']]);
            header('Location: dashboard.php');
            exit;
        }
        $_SESSION['intentos'] = ($_SESSION['intentos'] ?? 0) + 1;
        if ($_SESSION['intentos'] >= MAX_INTENTOS) {
            $_SESSION['bloqueo_hasta'] = time() + BLOQUEO_SEG;
            $_SESSION['intentos'] = 0;
        }
        $error = 'Correo o contraseña incorrectos.'; // mensaje genérico a propósito
    }
}

inicio_acceso('Iniciar sesión');
?>
    <h1>Bienvenido de nuevo</h1>
    <p class="acceso-sub">Ingresá con tu correo para entrar al sistema.</p>

    <?php if ($error): ?>
      <div class="alerta alerta-error" id="resumenErrores" role="alert" tabindex="-1"><?= ico('error') ?><div><?= e($error) ?></div></div>
    <?php endif; ?>

    <form method="POST" id="formLogin" action="login.php">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="mb-3">
        <label class="form-label" for="email">Correo electrónico</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Contraseña</label>
        <div class="campo-clave">
          <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
          <button type="button" class="ver-clave" data-ver-clave="password" aria-label="Mostrar contraseña" aria-pressed="false"><?= ico('ojo') ?></button>
        </div>
      </div>
      <button type="submit" class="btn btn-acento w-100">Ingresar</button>
    </form>

    <p class="acceso-pie">¿No tenés cuenta? <a href="registro.php">Registrate acá</a></p>

    <details class="demo">
      <summary><?= ico('info') ?>Usuarios de prueba</summary>
      <dl>
        <div><dt>Administrador</dt><dd>admin@controlstock.local · Admin2026!</dd></div>
        <div><dt>Encargado</dt><dd>encargado@controlstock.local · Encargado2026!</dd></div>
        <div><dt>Empleado</dt><dd>empleado@controlstock.local · Empleado2026!</dd></div>
        <div><dt>Invitado</dt><dd>invitado@controlstock.local · Invitado2026!</dd></div>
      </dl>
    </details>
<?php fin_acceso();
