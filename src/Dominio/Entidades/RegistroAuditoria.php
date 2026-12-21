<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

final class RegistroAuditoria extends EntidadBase
{
    public function __construct(
        ?int $id,
        private ?int $usuarioId,
        private string $entidad,
        private ?int $entidadId,
        private string $accion,
        private ?string $detalle = null,
        private ?string $ipOrigen = null,
        private ?string $fecha = null,
        private ?string $usuarioNombre = null
    ) {
        parent::__construct($id);
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            isset($fila['usuario_id']) && $fila['usuario_id'] !== null ? (int)$fila['usuario_id'] : null,
            (string)($fila['entidad'] ?? 'Sistema'),
            isset($fila['entidad_id']) && $fila['entidad_id'] !== null ? (int)$fila['entidad_id'] : null,
            (string)$fila['accion'],
            $fila['detalle'] ?? null,
            $fila['ip_origen'] ?? null,
            $fila['fecha'] ?? null,
            $fila['usuario_nombre'] ?? null
        );
    }

    public function getUsuarioId(): ?int { return $this->usuarioId; }
    public function getEntidad(): string { return $this->entidad; }
    public function getEntidadId(): ?int { return $this->entidadId; }
    public function getAccion(): string { return $this->accion; }
    public function getDetalle(): ?string { return $this->detalle; }
    public function getIpOrigen(): ?string { return $this->ipOrigen; }
    public function getFecha(): ?string { return $this->fecha; }
    public function getUsuarioNombre(): ?string { return $this->usuarioNombre; }
}
