<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

use App\Enums\EstadoPedido;
use App\Enums\TipoEntrega;
use App\Excepciones\EstadoInvalidoException;

final class Pedido extends EntidadBase
{
    /** @param list<PedidoDetalle> $detalles */
    public function __construct(
        ?int $id,
        private string $codigoPedido,
        private ?int $usuarioId,
        private string $clienteNombre,
        private ?string $clienteDocumento,
        private string $clienteTelefono,
        private ?string $clienteCorreo,
        private TipoEntrega $tipoEntrega,
        private ?string $direccionEnvio,
        private ?string $cuponCodigo,
        private float $subtotal,
        private float $descuento,
        private float $costoEnvio,
        private float $total,
        private EstadoPedido $estado = EstadoPedido::Pendiente,
        private ?string $notas = null,
        private ?string $creadoEn = null,
        private array $detalles = [],
        private ?Pago $pago = null
    ) {
        parent::__construct($id);
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (string)$fila['codigo_pedido'],
            isset($fila['usuario_id']) && $fila['usuario_id'] !== null ? (int)$fila['usuario_id'] : null,
            (string)$fila['cliente_nombre'],
            $fila['cliente_documento'] ?? null,
            (string)$fila['cliente_telefono'],
            $fila['cliente_correo'] ?? null,
            TipoEntrega::tryFrom((string)($fila['tipo_entrega'] ?? 'recojo_tienda')) ?? TipoEntrega::RecojoTienda,
            $fila['direccion_envio'] ?? null,
            $fila['cupon_codigo'] ?? null,
            (float)$fila['subtotal'],
            (float)($fila['descuento'] ?? 0.0),
            (float)($fila['costo_envio'] ?? 0.0),
            (float)$fila['total'],
            EstadoPedido::tryFrom((string)($fila['estado'] ?? 'pendiente')) ?? EstadoPedido::Pendiente,
            $fila['notas'] ?? null,
            $fila['creado_en'] ?? null
        );
    }

    public function cambiarEstado(EstadoPedido $nuevoEstado): void
    {
        if (!$this->estado->puedeTransicionarA($nuevoEstado)) {
            throw new EstadoInvalidoException(
                sprintf(
                    'El pedido %s no puede pasar de "%s" a "%s".',
                    $this->codigoPedido,
                    $this->estado->etiqueta(),
                    $nuevoEstado->etiqueta()
                ),
                ['actual' => $this->estado->value, 'destino' => $nuevoEstado->value]
            );
        }
        $this->estado = $nuevoEstado;
    }

    /** @param list<PedidoDetalle> $detalles */
    public function asignarDetalles(array $detalles): void { $this->detalles = $detalles; }
    public function asignarPago(?Pago $pago): void { $this->pago = $pago; }

    public function getCodigoPedido(): string { return $this->codigoPedido; }
    public function getUsuarioId(): ?int { return $this->usuarioId; }
    public function getClienteNombre(): string { return $this->clienteNombre; }
    public function getClienteDocumento(): ?string { return $this->clienteDocumento; }
    public function getClienteTelefono(): string { return $this->clienteTelefono; }
    public function getClienteCorreo(): ?string { return $this->clienteCorreo; }
    public function getTipoEntrega(): TipoEntrega { return $this->tipoEntrega; }
    public function getDireccionEnvio(): ?string { return $this->direccionEnvio; }
    public function getCuponCodigo(): ?string { return $this->cuponCodigo; }
    public function getSubtotal(): float { return $this->subtotal; }
    public function getDescuento(): float { return $this->descuento; }
    public function getCostoEnvio(): float { return $this->costoEnvio; }
    public function getTotal(): float { return $this->total; }
    public function getEstado(): EstadoPedido { return $this->estado; }
    public function getNotas(): ?string { return $this->notas; }
    public function getCreadoEn(): ?string { return $this->creadoEn; }
    /** @return list<PedidoDetalle> */
    public function getDetalles(): array { return $this->detalles; }
    public function getPago(): ?Pago { return $this->pago; }
}
