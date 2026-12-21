<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Descuento;

use App\Dominio\Entidades\Promocion;
use App\Excepciones\CuponInvalidoException;

final class CuponPorcentajeStrategy implements EstrategiaDescuentoInterface
{
    private int $ultimoPorcentaje = 0;
    private string $ultimoCodigo = '';

    public function calcularDescuento(float $subtotal, int $totalUnidades, ?Promocion $cupon = null): float
    {
        if ($cupon === null) {
            throw new CuponInvalidoException('No se proporcionó un cupón válido.');
        }

        $cupon->validarAplicabilidad($subtotal);
        $this->ultimoPorcentaje = $cupon->getPorcentajeDescuento();
        $this->ultimoCodigo = (string)($cupon->getCodigoCupon() ?? '');

        return round($subtotal * ($this->ultimoPorcentaje / 100), 2);
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Cupón %s (%d%% de descuento)', $this->ultimoCodigo, $this->ultimoPorcentaje);
    }

    public function obtenerNombreEstrategia(): string
    {
        return 'CuponPorcentajeStrategy';
    }
}
