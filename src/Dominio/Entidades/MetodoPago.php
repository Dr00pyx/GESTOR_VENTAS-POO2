<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

final class MetodoPago extends EntidadBase
{
    public function __construct(
        ?int $id,
        private string $codigo,
        private string $nombre,
        private ?string $instrucciones,
        private ?string $numeroCuenta,
        private bool $activo = true
    ) {
        parent::__construct($id);
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (string)($fila['codigo'] ?? 'contra_entrega'),
            (string)$fila['nombre'],
            $fila['instrucciones'] ?? null,
            $fila['numero_cuenta'] ?? null,
            (bool)($fila['activo'] ?? true)
        );
    }

    public function getCodigo(): string { return $this->codigo; }
    public function getNombre(): string { return $this->nombre; }
    public function getInstrucciones(): ?string { return $this->instrucciones; }
    public function getNumeroCuenta(): ?string { return $this->numeroCuenta; }
    public function estaActivo(): bool { return $this->activo; }
}
