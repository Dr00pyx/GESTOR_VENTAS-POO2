<?php
declare(strict_types=1);

namespace App\Enums;

enum TipoMovimientoStock: string
{
    case EntradaCompra         = 'entrada_compra';
    case SalidaVenta           = 'salida_venta';
    case AjusteManual          = 'ajuste_manual';
    case DevolucionCancelacion = 'devolucion_cancelacion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EntradaCompra         => 'Entrada / Compra',
            self::SalidaVenta           => 'Salida por Venta',
            self::AjusteManual          => 'Ajuste Manual',
            self::DevolucionCancelacion => 'Devolución por Cancelación',
        };
    }

    public function claseBadge(): string
    {
        return match ($this) {
            self::EntradaCompra         => 'bg-success',
            self::SalidaVenta           => 'bg-danger',
            self::AjusteManual          => 'bg-info text-dark',
            self::DevolucionCancelacion => 'bg-warning text-dark',
        };
    }
}
