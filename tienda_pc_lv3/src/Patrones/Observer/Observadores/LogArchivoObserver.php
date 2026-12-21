<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Observadores;

use App\Patrones\Observer\EventoDominioInterface;
use App\Patrones\Observer\ObservadorInterface;

/**
 * Observador concreto: registra todos los eventos de dominio en formato JSONL para trazabilidad técnica.
 */
final class LogArchivoObserver implements ObservadorInterface
{
    public function __construct(
        private readonly string $rutaLog
    ) {
    }

    public function eventosSuscritos(): array
    {
        return ['*'];
    }

    public function actualizar(EventoDominioInterface $evento): void
    {
        $dir = dirname($this->rutaLog);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $entrada = json_encode([
            'fecha'      => $evento->obtenerFecha()->format(DATE_ATOM),
            'evento'     => $evento->obtenerNombre(),
            'entidad'    => $evento->obtenerEntidad(),
            'entidad_id' => $evento->obtenerEntidadId(),
            'usuario_id' => $evento->obtenerUsuarioId(),
            'resumen'    => $evento->obtenerResumen(),
        ], JSON_UNESCAPED_UNICODE);

        if ($entrada !== false) {
            @file_put_contents($this->rutaLog, $entrada . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }
}
