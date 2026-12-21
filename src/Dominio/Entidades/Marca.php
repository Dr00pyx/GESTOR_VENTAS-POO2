<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

final class Marca extends EntidadBase
{
    public function __construct(
        ?int $id,
        private string $nombre,
        private bool $activo = true
    ) {
        parent::__construct($id);
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (string)$fila['nombre'],
            (bool)($fila['activo'] ?? true)
        );
    }

    public function getNombre(): string { return $this->nombre; }
    public function estaActivo(): bool { return $this->activo; }
}
