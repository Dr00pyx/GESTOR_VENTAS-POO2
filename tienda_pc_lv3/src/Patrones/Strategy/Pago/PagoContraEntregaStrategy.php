<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Pago;

use App\Dominio\Entidades\MetodoPago;
use App\Dominio\Entidades\Pago;
use App\Dominio\Entidades\Pedido;
use App\Enums\EstadoPago;

final class PagoContraEntregaStrategy implements EstrategiaPagoInterface
{
    public function procesar(Pedido $pedido, MetodoPago $metodo, ?string $codigoOperacion): Pago
    {
        return new Pago(
            null,
            (int)$pedido->getId(),
            (int)$metodo->getId(),
            $pedido->getTotal(),
            'CONTRA-ENTREGA',
            EstadoPago::Pendiente,
            'Pago programado al momento de recoger o recibir el pedido.'
        );
    }

    public function obtenerNombreEstrategia(): string
    {
        return 'PagoContraEntregaStrategy';
    }
}
