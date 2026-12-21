<?php
declare(strict_types=1);

namespace App\Controladores;

use App\Core\ConfiguracionTienda;
use App\Core\CsrfGuard;
use App\Core\ManejadorExcepciones;
use App\Excepciones\AppException;
use App\Traits\SanitizableTrait;

/**
 * Controlador base abstracto (MVC + Template Method + Manejo centralizado de excepciones).
 */
abstract class ControladorBase
{
    use SanitizableTrait;

    public function __construct(
        protected readonly ConfiguracionTienda $config
    ) {
    }

    protected function validarCsrf(): void
    {
        CsrfGuard::validar($_POST['_csrf_token'] ?? null);
    }

    protected function redirigir(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    protected function responderJson(array $datos, int $codigoHttp = 200): never
    {
        http_response_code($codigoHttp);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['_flashes'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    /** @return list<array{tipo: string, mensaje: string}> */
    public function consumirFlashes(): array
    {
        $flashes = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        return is_array($flashes) ? $flashes : [];
    }

    /**
     * Ejecuta una acción capturando excepciones de dominio de forma controlada para la UI.
     */
    protected function intentarAccion(callable $accion, ?string &$errorSalida = null): mixed
    {
        try {
            return $accion();
        } catch (AppException $e) {
            $errorSalida = $e->getMessage();
            return null;
        } catch (\Throwable $e) {
            ManejadorExcepciones::registrarEnLog($e);
            $errorSalida = 'Ocurrió un error inesperado al procesar la operación.';
            return null;
        }
    }
}
