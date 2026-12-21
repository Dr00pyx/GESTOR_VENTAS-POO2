<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Observadores;

use App\Patrones\Observer\EventoDominioInterface;
use App\Patrones\Observer\ObservadorInterface;

/**
 * Observador concreto: guarda alertas de stock crítico en archivo dedicado para reposición rápida.
 */
final class AlertaStockBajoObserver implements ObservadorInterface
{
    public function __construct(
        private readonly string $rutaArchivoAlerta
    ) {
    }

    public function eventosSuscritos(): array
    {
        return ['stock.bajo'];
    }

    public function actualizar(EventoDominioInterface $evento): void
    {
        $dir = dirname($this->rutaArchivoAlerta);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $linea = sprintf(
            "[%s] %s\n",
            $evento->obtenerFecha()->format('Y-m-d H:i:s'),
            $evento->obtenerResumen()
        );
        @file_put_contents($this->rutaArchivoAlerta, $linea, FILE_APPEND | LOCK_EX);
    }
}
