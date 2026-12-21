<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

use App\Enums\TipoMovimientoStock;

final class MovimientoInventario extends EntidadBase
{
    public function __construct(
        ?int $id,
        private int $productoId,
        private ?int $usuarioId,
        private TipoMovimientoStock $tipo,
        private int $cantidad,
        private int $stockAnterior,
        private int $stockNuevo,
        private ?string $referencia = null,
        private ?string $observacion = null,
        private ?string $fecha = null,
        private ?string $productoNombre = null,
        private ?string $usuarioNombre = null
    ) {
        parent::__construct($id);
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (int)$fila['producto_id'],
            isset($fila['usuario_id']) && $fila['usuario_id'] !== null ? (int)$fila['usuario_id'] : null,
            TipoMovimientoStock::tryFrom((string)$fila['tipo']) ?? TipoMovimientoStock::AjusteManual,
            (int)$fila['cantidad'],
            (int)$fila['stock_anterior'],
            (int)$fila['stock_nuevo'],
            $fila['referencia'] ?? null,
            $fila['observacion'] ?? null,
            $fila['fecha'] ?? null,
            $fila['producto_nombre'] ?? null,
            $fila['usuario_nombre'] ?? null
        );
    }

    public function getProductoId(): int { return $this->productoId; }
    public function getUsuarioId(): ?int { return $this->usuarioId; }
    public function getTipo(): TipoMovimientoStock { return $this->tipo; }
    public function getCantidad(): int { return $this->cantidad; }
    public function getStockAnterior(): int { return $this->stockAnterior; }
    public function getStockNuevo(): int { return $this->stockNuevo; }
    public function getReferencia(): ?string { return $this->referencia; }
    public function getObservacion(): ?string { return $this->observacion; }
    public function getFecha(): ?string { return $this->fecha; }
    public function getProductoNombre(): ?string { return $this->productoNombre; }
    public function getUsuarioNombre(): ?string { return $this->usuarioNombre; }
}
