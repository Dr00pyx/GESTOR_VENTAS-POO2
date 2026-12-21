<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción cuando una entidad solicitada no existe en el repositorio (HTTP 404).
 */
class EntidadNoEncontradaException extends AppException
{
    public function __construct(
        string $entidad,
        int|string $identificador,
        ?\Throwable $anterior = null
    ) {
        parent::__construct(
            sprintf('%s con identificador "%s" no fue encontrado.', $entidad, (string)$identificador),
            404,
            'ENTIDAD_NO_ENCONTRADA',
            ['entidad' => $entidad, 'identificador' => $identificador],
            $anterior
        );
    }
}
