<?php
declare(strict_types=1);

namespace App\Core;

use App\Excepciones\AppException;

/**
 * Manejador global de errores y excepciones no capturadas (POO2).
 * Registra trazas en storage/logs/app.log y entrega respuestas seguras HTML o JSON.
 */
final class ManejadorExcepciones
{
    private static bool $debug = false;
    private static string $rutaLog = '';

    public static function registrar(bool $debug, string $rutaLog): void
    {
        self::$debug = $debug;
        self::$rutaLog = $rutaLog;

        set_error_handler([self::class, 'manejarErrorPhp']);
        set_exception_handler([self::class, 'manejarExcepcion']);
    }

    public static function manejarErrorPhp(
        int $severidad,
        string $mensaje,
        string $archivo,
        int $linea
    ): bool {
        if (!(error_reporting() & $severidad)) {
            return false;
        }
        throw new \ErrorException($mensaje, 0, $severidad, $archivo, $linea);
    }

    public static function manejarExcepcion(\Throwable $e): never
    {
        self::registrarEnLog($e);

        $codigoHttp = $e instanceof AppException ? $e->getCodigoHttp() : 500;
        if (!headers_sent()) {
            http_response_code($codigoHttp);
        }

        if (self::esPeticionJson()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=UTF-8');
            }
            $payload = $e instanceof AppException
                ? $e->aArreglo(self::$debug)
                : [
                    'ok'      => false,
                    'codigo'  => 'ERROR_INTERNO',
                    'mensaje' => self::$debug ? $e->getMessage() : 'Ocurrió un error inesperado en el servidor.',
                ];

            if (self::$debug) {
                $payload['archivo'] = $e->getFile() . ':' . $e->getLine();
            }

            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
            exit;
        }

        $titulo = $e instanceof AppException ? 'Aviso del Sistema' : 'Error Interno del Sistema';
        $mensajeUsuario = ($e instanceof AppException || self::$debug)
            ? $e->getMessage()
            : 'Ha ocurrido un error inesperado. Por favor, intenta nuevamente o verifica la conexión de base de datos.';

        self::renderizarPaginaError($codigoHttp, $titulo, $mensajeUsuario, $e);
        exit;
    }

    public static function registrarEnLog(\Throwable $e): void
    {
        if (self::$rutaLog === '') {
            return;
        }

        $dir = dirname(self::$rutaLog);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $linea = sprintf(
            "[%s] %s (%d): %s en %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            (int)$e->getCode(),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        @file_put_contents(self::$rutaLog, $linea, FILE_APPEND | LOCK_EX);
    }

    private static function esPeticionJson(): bool
    {
        if (isset($_GET['ajax']) || isset($_POST['ajax'])) {
            return true;
        }
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return str_contains($accept, 'application/json') || strcasecmp($xhr, 'XMLHttpRequest') === 0;
    }

    private static function renderizarPaginaError(int $codigo, string $titulo, string $mensaje, \Throwable $e): void
    {
        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
        $detalleDebug = '';
        if (self::$debug) {
            $detalleDebug = '<pre class="mt-3 p-3 rounded text-start small bg-black text-warning overflow-auto" style="max-height:260px;">'
                . $esc(get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString())
                . '</pre>';
        }

        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">'
            . '<title>Error ' . $codigo . '</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
            . '</head><body class="bg-dark text-light d-flex align-items-center justify-content-center min-vh-100 p-3">'
            . '<div class="card bg-secondary bg-opacity-10 border-secondary text-center p-4 shadow-lg" style="max-width:640px;width:100%;">'
            . '<div class="display-4 fw-bold text-warning mb-2">' . $codigo . '</div>'
            . '<h4 class="fw-bold text-white mb-2">' . $esc($titulo) . '</h4>'
            . '<p class="text-light opacity-75 mb-3">' . $esc($mensaje) . '</p>'
            . $detalleDebug
            . '<div class="mt-3"><a href="javascript:history.back()" class="btn btn-outline-light btn-sm me-2">Volver</a>'
            . '<a href="index.php" class="btn btn-primary btn-sm">Ir al Inicio</a></div>'
            . '</div></body></html>';
    }
}
