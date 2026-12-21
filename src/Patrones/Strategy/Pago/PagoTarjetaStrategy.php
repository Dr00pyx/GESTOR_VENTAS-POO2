<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Pago;

use App\Dominio\Entidades\MetodoPago;
use App\Dominio\Entidades\Pago;
use App\Dominio\Entidades\Pedido;
use App\Enums\EstadoPago;

final class PagoTarjetaStrategy implements EstrategiaPagoInterface
{
    public function procesar(Pedido $pedido, MetodoPago $metodo, ?string $codigoOperacion): Pago
    {
        $codLimpio = trim((string)($codigoOperacion ?? ''));
        $referencia = $codLimpio !== '' ? $codLimpio : 'POS-' . strtoupper(bin2hex(random_bytes(3)));

        return new Pago(
            null,
            (int)$pedido->getId(),
            (int)$metodo->getId(),
            $pedido->getTotal(),
            $referencia,
            EstadoPago::Pendiente,
            'Solicitud con tarjeta registrada para cobro en enlace seguro o POS.'
        );
    }

    public function obtenerNombreEstrategia(): string
    {
        return 'PagoTarjetaStrategy';
    }
}
