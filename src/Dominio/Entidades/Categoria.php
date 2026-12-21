<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

final class Categoria extends EntidadBase
{
    public function __construct(
        ?int $id,
        private string $nombre,
        private ?string $slug = null,
        private string $icono = 'bi-cpu',
        private ?string $descripcion = null,
        private int $orden = 1,
        private bool $activo = true
    ) {
        parent::__construct($id);
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (string)$fila['nombre'],
            $fila['slug'] ?? null,
            (string)($fila['icono'] ?? 'bi-cpu'),
            $fila['descripcion'] ?? null,
            (int)($fila['orden'] ?? 1),
            (bool)($fila['activo'] ?? true)
        );
    }

    public function getNombre(): string { return $this->nombre; }
    public function getSlug(): ?string { return $this->slug; }
    public function getIcono(): string { return $this->icono; }
    public function getDescripcion(): ?string { return $this->descripcion; }
    public function getOrden(): int { return $this->orden; }
    public function estaActivo(): bool { return $this->activo; }
}
