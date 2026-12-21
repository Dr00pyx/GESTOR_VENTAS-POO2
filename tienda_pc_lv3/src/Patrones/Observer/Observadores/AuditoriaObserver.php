<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Observadores;

use App\Dominio\Entidades\RegistroAuditoria;
use App\Patrones\Observer\EventoDominioInterface;
use App\Patrones\Observer\ObservadorInterface;
use App\Repositorios\AuditoriaRepository;

/**
 * Observador concreto: registra automáticamente cada evento relevante en la tabla `auditoria`.
 */
final class AuditoriaObserver implements ObservadorInterface
{
    public function __construct(
        private readonly AuditoriaRepository $auditoriaRepo
    ) {
    }

    public function eventosSuscritos(): array
    {
        return ['*'];
    }

    public function actualizar(EventoDominioInterface $evento): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $registro = new RegistroAuditoria(
            null,
            $evento->obtenerUsuarioId(),
            $evento->obtenerEntidad(),
            $evento->obtenerEntidadId(),
            strtoupper(str_replace('.', '_', $evento->obtenerNombre())),
            $evento->obtenerResumen(),
            is_string($ip) ? $ip : null
        );
        $this->auditoriaRepo->registrar($registro);
    }
}
