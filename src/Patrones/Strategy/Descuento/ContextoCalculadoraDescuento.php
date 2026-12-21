<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Descuento;

use App\Dominio\Entidades\Promocion;

/**
 * Contexto del patrón Strategy para descuentos.
 */
final class ContextoCalculadoraDescuento
{
    public function __construct(
        private EstrategiaDescuentoInterface $estrategia
    ) {
    }

    public static function seleccionarAutomatica(
        ?Promocion $cupon,
        int $totalUnidades,
        int $minUnidadesVolumen = 5,
        int $porcentajeVolumen = 5
    ): self {
        if ($cupon !== null) {
            return new self(new CuponPorcentajeStrategy());
        }
        if ($totalUnidades >= $minUnidadesVolumen) {
            return new self(new DescuentoPorVolumenStrategy($minUnidadesVolumen, $porcentajeVolumen));
        }
        return new self(new SinDescuentoStrategy());
    }

    public function establecerEstrategia(EstrategiaDescuentoInterface $estrategia): void
    {
        $this->estrategia = $estrategia;
    }

    public function obtenerEstrategia(): EstrategiaDescuentoInterface
    {
        return $this->estrategia;
    }

    public function calcular(float $subtotal, int $totalUnidades, ?Promocion $cupon = null): float
    {
        return $this->estrategia->calcularDescuento($subtotal, $totalUnidades, $cupon);
    }
}
