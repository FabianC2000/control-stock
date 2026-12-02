<?php
// Crea notificaciones en la base de datos. El servidor WebSocket las detecta y las envía al instante
// a los usuarios conectados; si alguien está desconectado, las ve igual en su historial.
require_once __DIR__ . '/funciones.php';

// Una notificación para cada usuario de la lista
function notificar_usuarios(PDO $pdo, array $ids, string $tipo, string $titulo, string $mensaje, ?string $url = null, ?int $emisor = null): void {
    try {
        $st = $pdo->prepare('INSERT INTO notificaciones (usuario_id, emisor_id, tipo, titulo, mensaje, url) VALUES (?, ?, ?, ?, ?, ?)');
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            if ($id > 0) $st->execute([$id, $emisor, $tipo, mb_substr($titulo, 0, 120), $mensaje, $url]);
        }
    } catch (Throwable $t) {
        // Un aviso fallido nunca debe romper la operación principal (venta, ajuste de stock, etc.)
    }
}

// Una notificación para cada usuario activo con alguno de los roles indicados
function notificar_roles(PDO $pdo, array $roles, string $tipo, string $titulo, string $mensaje, ?string $url = null, ?int $emisor = null, ?int $excluir = null): void {
    try {
        $marcas = implode(',', array_fill(0, count($roles), '?'));
        $st = $pdo->prepare("SELECT id FROM usuarios WHERE activo = 1 AND rol IN ($marcas)");
        $st->execute($roles);
        $ids = array_filter(array_column($st->fetchAll(), 'id'), fn($i) => (int)$i !== (int)$excluir);
        notificar_usuarios($pdo, $ids, $tipo, $titulo, $mensaje, $url, $emisor);
    } catch (Throwable $t) {
    }
}

function avisar_stock_bajo(PDO $pdo, string $nombre, string $codigo, int $stock, int $minimo, ?int $excluir = null): void {
    notificar_roles(
        $pdo, ['admin', 'encargado'], 'stock',
        ($stock === 0 ? 'Sin stock: ' : 'Stock bajo: ') . $nombre,
        "$codigo quedó en $stock " . ($stock === 1 ? 'unidad' : 'unidades') . " (mínimo $minimo). Conviene reponer.",
        'productos.php?q=' . urlencode($codigo), null, $excluir
    );
}
