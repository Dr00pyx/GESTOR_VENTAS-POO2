<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Descuento;

use App\Dominio\Entidades\Promocion;

final class SinDescuentoStrategy implements EstrategiaDescuentoInterface
{
    public function calcularDescuento(float $subtotal, int $totalUnidades, ?Promocion $cupon = null): float
    {
        return 0.0;
    }

    public function obtenerDescripcion(): string
    {
        return 'Precio estándar sin descuento adicional';
    }

    public function obtenerNombreEstrategia(): string
    {
        return 'SinDescuentoStrategy';
    }
}
