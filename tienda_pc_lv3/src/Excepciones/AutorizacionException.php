<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción cuando un usuario carece de permisos o falla la protección CSRF (HTTP 403).
 */
class AutorizacionException extends AppException
{
    public function __construct(
        string $mensaje = 'No tienes permisos para realizar esta acción.',
        array $contexto = [],
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, 403, 'NO_AUTORIZADO', $contexto, $anterior);
    }
}
