<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción cuando fallan las credenciales o la sesión requerida (HTTP 401).
 */
class AutenticacionException extends AppException
{
    public function __construct(
        string $mensaje = 'Credenciales inválidas o sesión expirada.',
        array $contexto = [],
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, 401, 'NO_AUTENTICADO', $contexto, $anterior);
    }
}
