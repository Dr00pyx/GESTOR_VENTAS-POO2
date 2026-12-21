<?php
declare(strict_types=1);

namespace App\Controladores;

use App\Core\ConfiguracionTienda;
use App\Excepciones\AppException;
use App\Servicios\AutenticacionService;

final class AuthController extends ControladorBase
{
    public function __construct(
        private readonly AutenticacionService $auth,
        ConfiguracionTienda $config
    ) {
        parent::__construct($config);
    }

    /** @return array{error: ?string, nombreTienda: string} */
    public function login(): array
    {
        if ($this->auth->estaAutenticadoStaff()) {
            $this->redirigir('index.php');
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->validarCsrf();
                $this->auth->iniciarSesionStaff(
                    (string)($_POST['usuario'] ?? ''),
                    (string)($_POST['password'] ?? '')
                );
                $this->redirigir('index.php');
            } catch (AppException $e) {
                $error = $e->getMessage();
            }
        }

        return [
            'error'        => $error,
            'nombreTienda' => $this->config->obtener('nombre_tienda', 'CyberCore Hardware Perú'),
        ];
    }

    public function logout(): never
    {
        $this->auth->cerrarSesion();
        $this->redirigir('login.php');
    }
}
