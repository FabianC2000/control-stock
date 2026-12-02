<?php
// Búsqueda rápida (Ctrl + K): productos que coinciden con el texto
require_once 'includes/verificar_sesion.php';
require_once 'includes/vistas.php';
requerir_login();

$q = trim($_GET['q'] ?? '');
$productos = [];
if (mb_strlen($q) >= 2 && puede('empleado')) {
    foreach (array_slice(consultar_productos($pdo, ['q' => $q]), 0, 6) as $p) {
        $productos[] = [
            'titulo'  => $p['nombre'],
            'detalle' => $p['codigo'] . ' · Stock ' . (int)$p['stock'],
            'url'     => 'productos.php?q=' . urlencode($p['codigo']),
        ];
    }
}
json_salida(['productos' => $productos, 'clientes' => []]);
