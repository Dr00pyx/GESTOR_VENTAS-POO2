<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción para errores al subir, validar o almacenar archivos e imágenes (HTTP 422).
 */
class ArchivoInvalidoException extends AppException
{
    public function __construct(
        string $mensaje = 'El archivo subido no es válido.',
        array $contexto = [],
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, 422, 'ARCHIVO_INVALIDO', $contexto, $anterior);
    }
}
