<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Pago;

use App\Dominio\Entidades\MetodoPago;
use App\Excepciones\PagoException;

/**
 * Patrón Factory Method: selecciona la estrategia concreta de pago según el método configurado en BD.
 */
final class FabricaEstrategiaPago
{
    public function crear(MetodoPago $metodo): EstrategiaPagoInterface
    {
        return match ($metodo->getCodigo()) {
            'yape_plin'      => new PagoYapePlinStrategy(),
            'transferencia'  => new PagoTransferenciaStrategy(),
            'tarjeta'        => new PagoTarjetaStrategy(),
            'contra_entrega' => new PagoContraEntregaStrategy(),
            default          => throw new PagoException(
                sprintf('Método de pago "%s" no soportado por el procesador.', $metodo->getNombre())
            ),
        };
    }
}
