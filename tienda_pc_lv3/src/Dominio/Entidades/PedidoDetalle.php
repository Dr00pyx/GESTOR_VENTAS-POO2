<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

final class PedidoDetalle extends EntidadBase
{
    public function __construct(
        ?int $id,
        private ?int $pedidoId,
        private int $productoId,
        private int $cantidad,
        private float $precioUnitario,
        private float $subtotal,
        private ?string $productoNombre = null,
        private ?string $productoSku = null,
        private ?string $productoImagen = null
    ) {
        parent::__construct($id);
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            isset($fila['pedido_id']) ? (int)$fila['pedido_id'] : null,
            (int)$fila['producto_id'],
            (int)$fila['cantidad'],
            (float)$fila['precio_unitario'],
            (float)$fila['subtotal'],
            $fila['producto_nombre'] ?? null,
            $fila['producto_sku'] ?? null,
            $fila['producto_imagen'] ?? null
        );
    }

    public function asignarPedidoId(int $pedidoId): void { $this->pedidoId = $pedidoId; }
    public function getPedidoId(): ?int { return $this->pedidoId; }
    public function getProductoId(): int { return $this->productoId; }
    public function getCantidad(): int { return $this->cantidad; }
    public function getPrecioUnitario(): float { return $this->precioUnitario; }
    public function getSubtotal(): float { return $this->subtotal; }
    public function getProductoNombre(): ?string { return $this->productoNombre; }
    public function getProductoSku(): ?string { return $this->productoSku; }
    public function getProductoImagen(): ?string { return $this->productoImagen; }
}
