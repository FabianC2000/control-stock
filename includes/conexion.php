<?php
// Conexión a la base de datos con PDO (consultas preparadas).
// Los datos salen de variables de entorno (ver .env.example); si no existen, se usan los valores locales de XAMPP.
require_once __DIR__ . '/env.php';

define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_PORT', env('DB_PORT', '3307'));       // XAMPP en el puerto 3307; si usás el 3306, cambialo en .env
define('DB_NAME', env('DB_NAME', 'control_stock'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_SSL',  filter_var(env('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN));   // las bases en la nube exigen conexión cifrada
define('APP_DEBUG', filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));

function conectar_bd(): PDO {
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if (DB_SSL) {
        // Conexión cifrada verificando el certificado del servidor
        $opciones[PDO::MYSQL_ATTR_SSL_CA] = env('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
        $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
    return new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        $opciones
    );
}

try {
    $pdo = conectar_bd();
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Error de conexión a la base de datos: ' . $e->getMessage());   // queda en los logs del servidor
    die(APP_DEBUG
        ? 'Error de conexión a la base de datos: ' . htmlspecialchars($e->getMessage())
        : 'No se pudo conectar con la base de datos. Intentá de nuevo en unos minutos.');
}
