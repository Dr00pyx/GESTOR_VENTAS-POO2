<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Envio;

use App\Excepciones\ValidacionException;

final class EnvioDomicilioStrategy implements EstrategiaEnvioInterface
{
    public function __construct(
        private readonly float $tarifaPlana = 20.0,
        private readonly float $gratisDesde = 1500.0
    ) {
    }

    public function validarDatos(?string $direccion): void
    {
        $limpia = trim((string)($direccion ?? ''));
        if (mb_strlen($limpia, 'UTF-8') < 6) {
            throw new ValidacionException(
                'Para envío a domicilio o agencia debes ingresar una dirección o agencia de destino válida.',
                ['direccion_envio' => 'Ingresa al menos 6 caracteres con dirección/ciudad']
            );
        }
    }

    public function calcularCosto(float $subtotalConDescuento): float
    {
        if ($subtotalConDescuento >= $this->gratisDesde) {
            return 0.0;
        }
        return $this->tarifaPlana;
    }

    public function obtenerDetalle(float $subtotalConDescuento): string
    {
        if ($subtotalConDescuento >= $this->gratisDesde) {
            return sprintf('Envío GRATIS (compra >= S/ %.2f)', $this->gratisDesde);
        }
        return sprintf('Envío a domicilio / agencia (S/ %.2f)', $this->tarifaPlana);
    }

    public function obtenerNombreEstrategia(): string
    {
        return 'EnvioDomicilioStrategy';
    }
}
