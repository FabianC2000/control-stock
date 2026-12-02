<?php
// Comprueba en tiempo real si un valor ya está en uso (por ejemplo, el correo al registrarse)
require_once 'includes/funciones.php';

$permitidos = ['usuarios' => ['email']];   // lista blanca de tablas y campos
$tabla = $_GET['tabla'] ?? '';
$campo = $_GET['campo'] ?? '';
$valor = trim($_GET['valor'] ?? '');
$id    = (int)($_GET['id'] ?? 0);

if (!isset($permitidos[$tabla]) || !in_array($campo, $permitidos[$tabla], true) || $valor === '') {
    json_salida(['mensaje' => 'Consulta no válida.'], 422);
}

// Límite simple para que no se use para listar correos: 30 consultas cada 5 minutos por sesión
$_SESSION['ver_n'] = $_SESSION['ver_n'] ?? 0;
$_SESSION['ver_t'] = $_SESSION['ver_t'] ?? time();
if (time() - $_SESSION['ver_t'] > 300) { $_SESSION['ver_n'] = 0; $_SESSION['ver_t'] = time(); }
if (++$_SESSION['ver_n'] > 30) json_salida(['mensaje' => 'Demasiadas consultas. Esperá unos minutos.'], 429);

$st = $pdo->prepare("SELECT COUNT(*) FROM `$tabla` WHERE `$campo` = ? AND id <> ?");
$st->execute([$valor, $id]);
json_salida(['disponible' => $st->fetchColumn() == 0]);
