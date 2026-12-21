<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Eventos;

use App\Enums\TipoMovimientoStock;
use App\Patrones\Observer\EventoBase;

final class StockActualizadoEvento extends EventoBase
{
    public function __construct(
        int $productoId,
        string $productoNombre,
        TipoMovimientoStock $tipoMovimiento,
        int $cantidad,
        int $stockAnterior,
        int $stockNuevo,
        ?string $referencia = null,
        string $observacion = '',
        ?int $usuarioId = null
    ) {
        parent::__construct('Producto', $productoId, [
            'producto_id'     => $productoId,
            'producto_nombre' => $productoNombre,
            'tipo_movimiento' => $tipoMovimiento->value,
            'cantidad'        => $cantidad,
            'stock_anterior'  => $stockAnterior,
            'stock_nuevo'     => $stockNuevo,
            'referencia'      => $referencia,
            'observacion'     => $observacion,
        ], $usuarioId);
    }

    public function obtenerNombre(): string { return 'stock.actualizado'; }

    public function obtenerResumen(): string
    {
        return sprintf(
            'Stock de "%s": %d -> %d (%s | %s)',
            $this->datos['producto_nombre'],
            $this->datos['stock_anterior'],
            $this->datos['stock_nuevo'],
            $this->datos['tipo_movimiento'],
            $this->datos['observacion']
        );
    }
}
