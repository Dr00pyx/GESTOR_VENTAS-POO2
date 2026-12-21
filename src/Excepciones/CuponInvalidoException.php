<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción lanzada cuando un cupón promocional es inválido, expiró o no cumple el monto mínimo (HTTP 422).
 */
class CuponInvalidoException extends AppException
{
    public function __construct(
        string $mensaje = 'El cupón ingresado no es válido o ha expirado.',
        array $contexto = [],
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, 422, 'CUPON_INVALIDO', $contexto, $anterior);
    }
}
