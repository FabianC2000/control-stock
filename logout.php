<?php
require_once 'includes/funciones.php';

// Cierre de sesión solo por POST con token CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
    flash('ok', 'Cerraste sesión correctamente.');
    header('Location: login.php');
    exit;
}
header('Location: index.php');
exit;
