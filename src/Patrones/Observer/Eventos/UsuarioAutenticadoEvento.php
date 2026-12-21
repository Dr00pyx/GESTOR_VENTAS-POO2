<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Eventos;

use App\Patrones\Observer\EventoBase;

final class UsuarioAutenticadoEvento extends EventoBase
{
    public function __construct(
        int $usuarioId,
        string $usuario,
        string $rol,
        ?string $ip = null
    ) {
        parent::__construct('Usuario', $usuarioId, [
            'usuario' => $usuario,
            'rol'     => $rol,
            'ip'      => $ip,
        ], $usuarioId);
    }

    public function obtenerNombre(): string { return 'usuario.autenticado'; }

    public function obtenerResumen(): string
    {
        return sprintf(
            'Inicio de sesión exitoso de "%s" (Rol: %s, IP: %s).',
            $this->datos['usuario'],
            $this->datos['rol'],
            $this->datos['ip'] ?? 'desconocida'
        );
    }
}
