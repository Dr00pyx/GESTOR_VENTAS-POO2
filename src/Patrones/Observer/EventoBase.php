<?php
declare(strict_types=1);

namespace App\Patrones\Observer;

abstract class EventoBase implements EventoDominioInterface
{
    private readonly \DateTimeImmutable $fecha;

    /** @param array<string, mixed> $datos */
    public function __construct(
        protected readonly string $entidad,
        protected readonly ?int $entidadId,
        protected readonly array $datos = [],
        protected readonly ?int $usuarioId = null
    ) {
        $this->fecha = new \DateTimeImmutable('now');
    }

    public function obtenerEntidad(): string { return $this->entidad; }
    public function obtenerEntidadId(): ?int { return $this->entidadId; }
    public function obtenerDatos(): array { return $this->datos; }
    public function obtenerUsuarioId(): ?int { return $this->usuarioId; }
    public function obtenerFecha(): \DateTimeImmutable { return $this->fecha; }
}
