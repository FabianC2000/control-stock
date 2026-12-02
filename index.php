<?php
require_once 'includes/funciones.php';
header('Location: ' . (logueado() ? 'dashboard.php' : 'login.php'));
exit;
