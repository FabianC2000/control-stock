<?php
// Variables de entorno.
// En el servidor (Render) se cargan desde el panel; en tu PC se leen del archivo .env (que NO se sube a GitHub).
function env(string $clave, ?string $defecto = null): ?string {
    static $archivo = null;
    if ($archivo === null) {
        $archivo = [];
        $ruta = __DIR__ . '/../.env';
        if (is_file($ruta)) {
            foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
                $linea = trim($linea);
                if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) continue;
                [$k, $v] = explode('=', $linea, 2);
                $archivo[trim($k)] = trim(trim($v), "\"'");
            }
        }
    }
    $valor = getenv($clave);
    if ($valor !== false && $valor !== '') return $valor;
    return $archivo[$clave] ?? $defecto;
}
