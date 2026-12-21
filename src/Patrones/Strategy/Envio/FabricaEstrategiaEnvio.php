<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Envio;

use App\Enums\TipoEntrega;

/**
 * Patrón Factory Method: instancia la estrategia de entrega según TipoEntrega.
 */
final class FabricaEstrategiaEnvio
{
    public function __construct(
        private readonly float $tarifaPlana = 20.0,
        private readonly float $gratisDesde = 1500.0
    ) {
    }

    public function crear(TipoEntrega $tipo): EstrategiaEnvioInterface
    {
        return match ($tipo) {
            TipoEntrega::RecojoTienda   => new RecojoEnTiendaStrategy(),
            TipoEntrega::EnvioDomicilio => new EnvioDomicilioStrategy($this->tarifaPlana, $this->gratisDesde),
        };
    }
}
