<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción lanzada ante una transición de estado no permitida en pedidos o pagos (HTTP 409).
 */
class EstadoInvalidoException extends AppException
{
    public function __construct(
        string $mensaje = 'Transición de estado no permitida.',
        array $contexto = [],
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, 409, 'TRANSICION_ESTADO_INVALIDA', $contexto, $anterior);
    }
}
