<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Pago;

use App\Dominio\Entidades\MetodoPago;
use App\Dominio\Entidades\Pago;
use App\Dominio\Entidades\Pedido;

/**
 * Patrón Strategy (Interfaz): define el procesamiento específico para cada pasarela o método de pago.
 */
interface EstrategiaPagoInterface
{
    public function procesar(Pedido $pedido, MetodoPago $metodo, ?string $codigoOperacion): Pago;

    public function obtenerNombreEstrategia(): string;
}
