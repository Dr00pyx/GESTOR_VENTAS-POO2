<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción para errores de validación de entrada o formularios (HTTP 422).
 */
class ValidacionException extends AppException
{
    /** @param array<string, string> $errores */
    public function __construct(
        string $mensaje = 'Los datos proporcionados no son válidos.',
        private readonly array $errores = [],
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, 422, 'ERROR_VALIDACION', ['errores' => $errores], $anterior);
    }

    /** @return array<string, string> */
    public function getErrores(): array
    {
        return $this->errores;
    }
}
