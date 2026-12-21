<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Descuento;

use App\Dominio\Entidades\Promocion;

/**
 * Estrategia automática mayorista: aplica descuento por volumen cuando el cliente lleva N o más unidades.
 */
final class DescuentoPorVolumenStrategy implements EstrategiaDescuentoInterface
{
    public function __construct(
        private readonly int $minimoUnidades = 5,
        private readonly int $porcentaje = 5
    ) {
    }

    public function calcularDescuento(float $subtotal, int $totalUnidades, ?Promocion $cupon = null): float
    {
        if ($totalUnidades < $this->minimoUnidades || $subtotal <= 0) {
            return 0.0;
        }
        return round($subtotal * ($this->porcentaje / 100), 2);
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Descuento Mayorista Automático (%d%% por %d+ componentes)', $this->porcentaje, $this->minimoUnidades);
    }

    public function obtenerNombreEstrategia(): string
    {
        return 'DescuentoPorVolumenStrategy';
    }
}
