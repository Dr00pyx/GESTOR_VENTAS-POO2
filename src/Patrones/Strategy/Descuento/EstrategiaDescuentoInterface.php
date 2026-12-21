<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Descuento;

use App\Dominio\Entidades\Promocion;

/**
 * Patrón Strategy (Interfaz): define el contrato para algoritmos intercambiables de cálculo de descuento.
 */
interface EstrategiaDescuentoInterface
{
    public function calcularDescuento(float $subtotal, int $totalUnidades, ?Promocion $cupon = null): float;

    public function obtenerDescripcion(): string;

    public function obtenerNombreEstrategia(): string;
}
