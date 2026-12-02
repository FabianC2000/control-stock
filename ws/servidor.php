<?php
/*
 * Servidor WebSocket de notificaciones (Ratchet).
 * Se inicia desde la carpeta del proyecto con:   php ws/servidor.php
 *
 *  - El navegador se conecta con un token firmado (ver includes/ws_config.php).
 *  - Los mensajes directos entre usuarios llegan por el WebSocket, se guardan en MySQL y se reenvían al instante.
 *  - Los avisos que genera el sitio (ventas, stock, cambios de rol) se guardan en la tabla `notificaciones`;
 *    este servidor revisa la tabla cada 1,5 segundos y los empuja a los usuarios conectados.
 */

use Ratchet\App;
use Ratchet\ConnectionInterface;
use Ratchet\MessageComponentInterface;
use React\EventLoop\Loop;

// Ratchet y sus dependencias: si instalaste con Composer se usa vendor/; si no, el paquete
// ws/ratchet.phar (un solo archivo con las mismas librerías), así no hace falta Composer.
if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
} else {
    require 'phar://' . __DIR__ . '/ratchet.phar/vendor/autoload.php';
}
require __DIR__ . '/../includes/ws_config.php';
require __DIR__ . '/../includes/conexion.php';   // define las constantes DB_* y la variable $pdo

date_default_timezone_set('America/Argentina/Jujuy');

function registrar(string $texto): void { echo '[' . date('H:i:s') . '] ' . $texto . PHP_EOL; }

function nuevaConexion(): PDO {
    return new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
}

class ServidorNotificaciones implements MessageComponentInterface
{
    private SplObjectStorage $clientes;   // conexión => ['u' => id, 'n' => nombre, 't' => marcas de tiempo]
    private PDO $pdo;
    private int $ultimoId = 0;            // última notificación que ya se revisó
    private array $enviadas = [];         // ids que el propio servidor ya empujó (para no repetirlas)

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->clientes = new SplObjectStorage();
        $this->ultimoId = (int)$this->consulta('SELECT COALESCE(MAX(id), 0) FROM notificaciones')->fetchColumn();
    }

    // Ejecuta una consulta; si MySQL cerró la conexión por inactividad, reconecta y reintenta una vez
    private function consulta(string $sql, array $par = []): PDOStatement
    {
        for ($intento = 0; ; $intento++) {
            try {
                $st = $this->pdo->prepare($sql);
                $st->execute($par);
                return $st;
            } catch (PDOException $e) {
                $perdida = str_contains($e->getMessage(), 'gone away') || str_contains($e->getMessage(), 'Lost connection');
                if ($intento === 0 && $perdida) { $this->pdo = nuevaConexion(); continue; }
                throw $e;
            }
        }
    }

    private function noLeidas(int $uid): int
    {
        return (int)$this->consulta('SELECT COUNT(*) FROM notificaciones WHERE usuario_id = ? AND leida = 0', [$uid])->fetchColumn();
    }

    private function enviar(ConnectionInterface $c, array $datos): void
    {
        $c->send(json_encode($datos, JSON_UNESCAPED_UNICODE));
    }

    private function error(ConnectionInterface $c, string $mensaje, string $codigo = 'validacion'): void
    {
        $this->enviar($c, ['evento' => 'error', 'codigo' => $codigo, 'mensaje' => $mensaje]);
    }

    public function onOpen(ConnectionInterface $conn): void
    {
        parse_str($conn->httpRequest->getUri()->getQuery(), $q);
        $datos = ws_verificar_token((string)($q['t'] ?? ''));
        if (!$datos) {
            $this->error($conn, 'Sesión no válida o vencida. Recargá la página.', 'token');
            $conn->close();
            return;
        }
        $this->clientes->attach($conn, ['u' => $datos['u'], 'n' => $datos['n'], 't' => []]);
        registrar("Conectado: {$datos['n']} (usuario {$datos['u']}). En línea: " . count($this->clientes));
        $this->enviar($conn, ['evento' => 'conectado', 'no_leidas' => $this->noLeidas($datos['u'])]);
        $this->difundirEnLinea();
    }

    public function onClose(ConnectionInterface $conn): void
    {
        if ($this->clientes->contains($conn)) {
            $info = $this->clientes[$conn];
            $this->clientes->detach($conn);
            registrar("Desconectado: {$info['n']}. En línea: " . count($this->clientes));
            $this->difundirEnLinea();
        }
    }

    public function onError(ConnectionInterface $conn, \Exception $e): void
    {
        registrar('Error: ' . $e->getMessage());
        $conn->close();
    }

    public function onMessage(ConnectionInterface $from, $msg): void
    {
        if (!$this->clientes->contains($from) || strlen($msg) > 4000) return;
        if ($this->limitado($from)) { $this->error($from, 'Estás enviando demasiado rápido. Esperá unos segundos.'); return; }

        $m = json_decode($msg, true);
        if (!is_array($m)) return;

        if (($m['evento'] ?? '') === 'mensaje') {
            $this->mensajeDirecto($from, $m);
        }
    }

    // Máximo 10 mensajes cada 10 segundos por conexión
    private function limitado(ConnectionInterface $c): bool
    {
        $info = $this->clientes[$c];
        $ahora = microtime(true);
        $info['t'] = array_values(array_filter($info['t'], fn($x) => $ahora - $x < 10));
        $info['t'][] = $ahora;
        $this->clientes[$c] = $info;
        return count($info['t']) > 10;
    }

    private function mensajeDirecto(ConnectionInterface $from, array $m): void
    {
        $yo = $this->clientes[$from];
        $dest = (int)($m['destinatario_id'] ?? 0);
        $texto = trim((string)($m['mensaje'] ?? ''));

        if ($texto === '' || mb_strlen($texto) > 500) { $this->error($from, 'El mensaje debe tener entre 1 y 500 caracteres.'); return; }
        if ($dest <= 0 || $dest === $yo['u']) { $this->error($from, 'Elegí un destinatario válido.'); return; }
        if (!$this->consulta('SELECT id FROM usuarios WHERE id = ? AND activo = 1', [$dest])->fetch()) {
            $this->error($from, 'El destinatario no existe o está desactivado.');
            return;
        }

        $this->consulta(
            'INSERT INTO notificaciones (usuario_id, emisor_id, tipo, titulo, mensaje, url) VALUES (?, ?, ?, ?, ?, ?)',
            [$dest, $yo['u'], 'mensaje', 'Mensaje de ' . $yo['n'], $texto, 'notificaciones.php']
        );
        $id = (int)$this->pdo->lastInsertId();
        $this->enviadas[$id] = true;   // ya se la mandamos nosotros; el revisor periódico la va a saltear

        $fila = $this->consulta(
            "SELECT n.id, n.usuario_id, n.tipo, n.titulo, n.mensaje, n.url, n.fecha, CONCAT(u.nombre, ' ', u.apellido) AS emisor
             FROM notificaciones n LEFT JOIN usuarios u ON u.id = n.emisor_id WHERE n.id = ?", [$id]
        )->fetch();
        if ($fila) $this->empujar($fila);
        $this->enviar($from, ['evento' => 'enviado']);
        registrar("Mensaje de {$yo['n']} al usuario $dest");
    }

    // Envía una notificación a todas las conexiones abiertas de su destinatario (puede tener varias pestañas)
    private function empujar(array $f): void
    {
        $uid = (int)$f['usuario_id'];
        $destinos = [];
        foreach ($this->clientes as $c) {
            if ($this->clientes[$c]['u'] === $uid) $destinos[] = $c;
        }
        if (!$destinos) return;
        $paquete = [
            'evento' => 'notificacion',
            'datos' => [
                'id' => (int)$f['id'], 'tipo' => $f['tipo'], 'titulo' => $f['titulo'], 'mensaje' => $f['mensaje'],
                'url' => $f['url'], 'fecha' => date('d/m/Y H:i', strtotime($f['fecha'])), 'emisor' => $f['emisor'],
            ],
            'no_leidas' => $this->noLeidas($uid),
        ];
        foreach ($destinos as $c) $this->enviar($c, $paquete);
    }

    // Se ejecuta cada 1,5 segundos: busca avisos nuevos creados por el sitio web
    public function revisarNuevas(): void
    {
        try {
            $filas = $this->consulta(
                "SELECT n.id, n.usuario_id, n.tipo, n.titulo, n.mensaje, n.url, n.fecha, CONCAT(u.nombre, ' ', u.apellido) AS emisor
                 FROM notificaciones n LEFT JOIN usuarios u ON u.id = n.emisor_id
                 WHERE n.id > ? ORDER BY n.id LIMIT 100", [$this->ultimoId]
            )->fetchAll();
            foreach ($filas as $f) {
                $this->ultimoId = max($this->ultimoId, (int)$f['id']);
                if (isset($this->enviadas[(int)$f['id']])) { unset($this->enviadas[(int)$f['id']]); continue; }
                $this->empujar($f);
            }
        } catch (Throwable $t) {
            registrar('No se pudo revisar la base: ' . $t->getMessage());
        }
    }

    // Lista de personas conectadas, para mostrarla en la pantalla de notificaciones
    private function difundirEnLinea(): void
    {
        $unicos = [];
        foreach ($this->clientes as $c) {
            $i = $this->clientes[$c];
            $unicos[$i['u']] = ['id' => $i['u'], 'nombre' => $i['n']];
        }
        $paquete = ['evento' => 'en_linea', 'usuarios' => array_values($unicos)];
        foreach ($this->clientes as $c) $this->enviar($c, $paquete);
    }
}

$loop = Loop::get();
$servidor = new ServidorNotificaciones($pdo);
$app = new App(WS_HOST, WS_PUERTO, WS_BIND, $loop);
$app->route(WS_RUTA, $servidor, WS_ORIGENES);
$loop->addPeriodicTimer(1.5, fn() => $servidor->revisarNuevas());

registrar('Servidor de notificaciones escuchando en ' . WS_URL . ' (Ctrl + C para detenerlo)');
$app->run();
