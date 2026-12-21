<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción de negocio cuando se solicita una cantidad superior al inventario disponible (HTTP 409).
 */
class StockInsuficienteException extends AppException
{
    public function __construct(
        private readonly int $productoId,
        private readonly string $productoNombre,
        private readonly int $solicitado,
        private readonly int $disponible,
        ?\Throwable $anterior = null
    ) {
        $mensaje = $disponible <= 0
            ? sprintf('El componente "%s" se encuentra agotado.', $productoNombre)
            : sprintf(
                'Stock insuficiente para "%s": solicitaste %d und., pero solo quedan %d disponibles.',
                $productoNombre,
                $solicitado,
                $disponible
            );

        parent::__construct(
            $mensaje,
            409,
            'STOCK_INSUFICIENTE',
            [
                'producto_id'     => $productoId,
                'producto_nombre' => $productoNombre,
                'solicitado'      => $solicitado,
                'disponible'      => $disponible,
            ],
            $anterior
        );
    }

    public function getProductoId(): int
    {
        return $this->productoId;
    }

    public function getProductoNombre(): string
    {
        return $this->productoNombre;
    }

    public function getSolicitado(): int
    {
        return $this->solicitado;
    }

    public function getDisponible(): int
    {
        return $this->disponible;
    }
}
