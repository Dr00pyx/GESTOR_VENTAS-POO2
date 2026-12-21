<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción base abstracta del dominio de la aplicación (POO2).
 * Centraliza código HTTP, código simbólico de error y contexto estructurado.
 */
abstract class AppException extends \RuntimeException
{
    public function __construct(
        string $mensaje,
        protected readonly int $codigoHttp = 500,
        protected readonly string $codigoError = 'ERROR_APLICACION',
        protected readonly array $contexto = [],
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, $codigoHttp, $anterior);
    }

    public function getCodigoHttp(): int
    {
        return $this->codigoHttp;
    }

    public function getCodigoError(): string
    {
        return $this->codigoError;
    }

    public function getContexto(): array
    {
        return $this->contexto;
    }

    public function aArreglo(bool $incluirDetalle = false): array
    {
        $salida = [
            'ok'      => false,
            'codigo'  => $this->codigoError,
            'mensaje' => $this->getMessage(),
        ];

        if ($incluirDetalle && !empty($this->contexto)) {
            $salida['contexto'] = $this->contexto;
        }

        return $salida;
    }
}
