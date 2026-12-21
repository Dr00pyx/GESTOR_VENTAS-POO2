<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Envio;

final class RecojoEnTiendaStrategy implements EstrategiaEnvioInterface
{
    public function validarDatos(?string $direccion): void
    {
        // El recojo en tienda no requiere dirección de envío obligatoria
    }

    public function calcularCosto(float $subtotalConDescuento): float
    {
        return 0.0;
    }

    public function obtenerDetalle(float $subtotalConDescuento): string
    {
        return 'Recojo gratuito en sede principal';
    }

    public function obtenerNombreEstrategia(): string
    {
        return 'RecojoEnTiendaStrategy';
    }
}
