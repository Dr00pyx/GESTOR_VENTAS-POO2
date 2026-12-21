<?php
declare(strict_types=1);

namespace App\Servicios;

use App\Dominio\Entidades\Usuario;
use App\Excepciones\AutenticacionException;
use App\Excepciones\AutorizacionException;
use App\Patrones\Observer\Eventos\UsuarioAutenticadoEvento;
use App\Patrones\Observer\GestorEventos;
use App\Repositorios\UsuarioRepository;

/**
 * Servicio de autenticación y control de sesiones para el panel administrativo.
 */
final class AutenticacionService
{
    public function __construct(
        private readonly UsuarioRepository $usuarioRepo,
        private readonly GestorEventos $eventos
    ) {
    }

    public function iniciarSesionStaff(string $nombreUsuario, string $clavePlana): Usuario
    {
        $nombreUsuario = trim($nombreUsuario);
        if ($nombreUsuario === '' || $clavePlana === '') {
            throw new AutenticacionException('Debes ingresar tu usuario y contraseña.');
        }

        $usuario = $this->usuarioRepo->buscarPorUsuario($nombreUsuario);
        if ($usuario === null || !$usuario->verificarClave($clavePlana)) {
            throw new AutenticacionException('Usuario o contraseña incorrectos.');
        }

        if (!$usuario->esStaff()) {
            throw new AutorizacionException('Tu cuenta pertenece a un cliente y no tiene permisos para el Panel Administrativo.');
        }

        // Actualización progresiva segura a bcrypt real
        if ($usuario->necesitaRehash()) {
            $nuevoHash = password_hash($clavePlana, PASSWORD_DEFAULT);
            $this->usuarioRepo->actualizarHashPassword((int)$usuario->getId(), $nuevoHash);
            $usuario->actualizarHash($nuevoHash);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['admin_id']      = $usuario->getId();
        $_SESSION['admin_usuario'] = $usuario->getUsuario();
        $_SESSION['admin_nombre']  = $usuario->getNombreCompleto();
        $_SESSION['admin_rol']     = $usuario->getRol()->etiqueta();

        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $this->eventos->notificar(new UsuarioAutenticadoEvento(
            (int)$usuario->getId(),
            $usuario->getUsuario(),
            $usuario->getRol()->etiqueta(),
            is_string($ip) ? $ip : null
        ));

        return $usuario;
    }

    public function estaAutenticadoStaff(): bool
    {
        return !empty($_SESSION['admin_id']);
    }

    public function usuarioActualId(): ?int
    {
        return isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
    }

    public function requiereStaff(): void
    {
        if (!$this->estaAutenticadoStaff()) {
            header('Location: login.php');
            exit;
        }
    }

    public function cerrarSesion(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
