<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Pago;

use App\Dominio\Entidades\MetodoPago;
use App\Dominio\Entidades\Pago;
use App\Dominio\Entidades\Pedido;
use App\Enums\EstadoPago;

final class PagoTransferenciaStrategy implements EstrategiaPagoInterface
{
    public function procesar(Pedido $pedido, MetodoPago $metodo, ?string $codigoOperacion): Pago
    {
        $codLimpio = trim((string)($codigoOperacion ?? ''));
        $referencia = $codLimpio !== '' ? $codLimpio : 'TRANSF-POR-CONFIRMAR';

        return new Pago(
            null,
            (int)$pedido->getId(),
            (int)$metodo->getId(),
            $pedido->getTotal(),
            $referencia,
            EstadoPago::Pendiente,
            'Transferencia interbancaria/BCP pendiente de conciliación.'
        );
    }

    public function obtenerNombreEstrategia(): string
    {
        return 'PagoTransferenciaStrategy';
    }
}
