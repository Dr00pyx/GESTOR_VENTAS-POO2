<?php
declare(strict_types=1);

use App\Autoloader;
use App\Core\ContenedorServicios;
use App\Core\EnvLoader;
use App\Core\ManejadorExcepciones;

$raizProyecto = dirname(__DIR__);

require_once $raizProyecto . '/src/Autoloader.php';
Autoloader::registrar($raizProyecto . '/src');

EnvLoader::cargar($raizProyecto . '/.env');

$debug = EnvLoader::obtenerBool('APP_DEBUG', EnvLoader::obtener('APP_ENV', 'local') === 'local');
ManejadorExcepciones::registrar($debug, $raizProyecto . '/storage/logs/app.log');

if (session_status() === PHP_SESSION_NONE) {
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

return new ContenedorServicios($raizProyecto);
