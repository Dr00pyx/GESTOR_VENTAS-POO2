<?php
declare(strict_types=1);

namespace App\Patrones\Strategy\Envio;

/**
 * Patrón Strategy (Interfaz): define el cálculo y validación de entrega / envío.
 */
interface EstrategiaEnvioInterface
{
    public function validarDatos(?string $direccion): void;

    public function calcularCosto(float $subtotalConDescuento): float;

    public function obtenerDetalle(float $subtotalConDescuento): string;

    public function obtenerNombreEstrategia(): string;
}
