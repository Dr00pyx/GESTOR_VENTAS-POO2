<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Eventos;

use App\Patrones\Observer\EventoBase;

final class StockBajoEvento extends EventoBase
{
    public function __construct(
        int $productoId,
        string $sku,
        string $productoNombre,
        int $stockActual,
        int $stockMinimo,
        ?int $usuarioId = null
    ) {
        parent::__construct('Producto', $productoId, [
            'sku'             => $sku,
            'producto_nombre' => $productoNombre,
            'stock_actual'    => $stockActual,
            'stock_minimo'    => $stockMinimo,
        ], $usuarioId);
    }

    public function obtenerNombre(): string { return 'stock.bajo'; }

    public function obtenerResumen(): string
    {
        return sprintf(
            'ALERTA STOCK BAJO: "%s" (%s) tiene %d uds. (mínimo recomendado: %d).',
            $this->datos['producto_nombre'],
            $this->datos['sku'],
            $this->datos['stock_actual'],
            $this->datos['stock_minimo']
        );
    }
}
