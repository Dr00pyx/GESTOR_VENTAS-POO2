<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción para errores durante el procesamiento o verificación de pagos (HTTP 422).
 */
class PagoException extends AppException
{
    public function __construct(
        string $mensaje = 'No se pudo procesar la operación de pago.',
        array $contexto = [],
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, 422, 'ERROR_PAGO', $contexto, $anterior);
    }
}
