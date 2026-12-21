<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Pago;

use App\Dominio\Entidades\MetodoPago;
use App\Dominio\Entidades\Pago;
use App\Dominio\Entidades\Pedido;
use App\Enums\EstadoPago;

final class PagoYapePlinStrategy implements EstrategiaPagoInterface
{
    public function procesar(Pedido $pedido, MetodoPago $metodo, ?string $codigoOperacion): Pago
    {
        $codLimpio = trim((string)($codigoOperacion ?? ''));
        $referencia = $codLimpio !== '' ? $codLimpio : 'YAPE-POR-CONFIRMAR';

        return new Pago(
            null,
            (int)$pedido->getId(),
            (int)$metodo->getId(),
            $pedido->getTotal(),
            $referencia,
            EstadoPago::Pendiente,
            'Pago registrado con billetera digital (Yape/Plin), pendiente de validación.'
        );
    }

    public function obtenerNombreEstrategia(): string
    {
        return 'PagoYapePlinStrategy';
    }
}
