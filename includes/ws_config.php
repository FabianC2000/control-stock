<?php
// Configuración del servidor WebSocket (notificaciones en tiempo real) y token de acceso.
// Lo leen el sitio web y el servidor WebSocket (php ws/servidor.php). Todo se puede cambiar por variables de entorno.
require_once __DIR__ . '/env.php';

define('WS_ACTIVO', filter_var(env('WS_ACTIVO', 'true'), FILTER_VALIDATE_BOOLEAN));  // en Render gratuito: false
define('WS_HOST', env('WS_HOST', 'localhost'));       // nombre que usa el navegador (debe coincidir con la dirección del sitio)
define('WS_PUERTO', (int)env('WS_PUERTO', '8080'));
const WS_RUTA = '/notificaciones';
define('WS_URL', env('WS_URL', 'ws://' . WS_HOST . ':' . WS_PUERTO . WS_RUTA));
define('WS_BIND', env('WS_BIND', '127.0.0.1'));       // '0.0.0.0' para escuchar en toda la red
define('WS_ORIGENES', array_map('trim', explode(',', env('WS_ORIGENES', 'localhost,127.0.0.1'))));
const WS_TOKEN_VIDA = 28800;                          // el token vale 8 horas

// IMPORTANTE: en producción definí WS_SECRETO como variable de entorno con una clave larga y aleatoria.
define('WS_SECRETO', env('WS_SECRETO', 'cambiame-por-una-clave-larga-y-aleatoria-2026'));

function ws_b64(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function ws_desb64(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/')); }

// El sitio genera un token firmado con la identidad del usuario ya autenticado.
// El navegador lo presenta al conectarse: así el servidor WebSocket sabe quién es sin confiar en datos del cliente.
function ws_token(int $idUsuario, string $nombre): string {
    $cuerpo = ws_b64(json_encode(['u' => $idUsuario, 'n' => $nombre, 'e' => time() + WS_TOKEN_VIDA], JSON_UNESCAPED_UNICODE));
    return $cuerpo . '.' . hash_hmac('sha256', $cuerpo, WS_SECRETO);
}

// Devuelve ['u' => id, 'n' => nombre] o null si la firma no coincide o venció.
function ws_verificar_token(string $token): ?array {
    $partes = explode('.', $token);
    if (count($partes) !== 2) return null;
    if (!hash_equals(hash_hmac('sha256', $partes[0], WS_SECRETO), $partes[1])) return null;
    $d = json_decode(ws_desb64($partes[0]), true);
    if (!is_array($d) || ($d['e'] ?? 0) < time() || (int)($d['u'] ?? 0) <= 0) return null;
    return ['u' => (int)$d['u'], 'n' => (string)($d['n'] ?? 'Usuario')];
}
