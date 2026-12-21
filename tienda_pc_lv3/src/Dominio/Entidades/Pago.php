<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

use App\Enums\EstadoPago;
use App\Excepciones\PagoException;

final class Pago extends EntidadBase
{
    public function __construct(
        ?int $id,
        private int $pedidoId,
        private int $metodoPagoId,
        private float $monto,
        private ?string $codigoOperacion,
        private EstadoPago $estadoPago = EstadoPago::Pendiente,
        private ?string $observacion = null,
        private ?string $fechaPago = null,
        private ?string $verificadoEn = null,
        private ?string $metodoNombre = null
    ) {
        parent::__construct($id);
        if ($monto < 0) {
            throw new PagoException('El monto del pago no puede ser negativo.');
        }
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (int)$fila['pedido_id'],
            (int)$fila['metodo_pago_id'],
            (float)$fila['monto'],
            $fila['codigo_operacion'] ?? null,
            EstadoPago::tryFrom((string)($fila['estado_pago'] ?? 'pendiente')) ?? EstadoPago::Pendiente,
            $fila['observacion'] ?? null,
            $fila['fecha_pago'] ?? null,
            $fila['verificado_en'] ?? null,
            $fila['metodo_nombre'] ?? null
        );
    }

    public function verificar(?string $observacion = null): void
    {
        if ($this->estadoPago === EstadoPago::Rechazado) {
            throw new PagoException('No se puede verificar un pago que ya fue rechazado.');
        }
        $this->estadoPago = EstadoPago::Verificado;
        $this->observacion = $observacion ?? $this->observacion;
        $this->verificadoEn = date('Y-m-d H:i:s');
    }

    public function rechazar(?string $observacion = null): void
    {
        if ($this->estadoPago === EstadoPago::Verificado) {
            throw new PagoException('No se puede rechazar un pago que ya fue verificado.');
        }
        $this->estadoPago = EstadoPago::Rechazado;
        $this->observacion = $observacion ?? 'Pago rechazado por administración';
    }

    public function getPedidoId(): int { return $this->pedidoId; }
    public function getMetodoPagoId(): int { return $this->metodoPagoId; }
    public function getMonto(): float { return $this->monto; }
    public function getCodigoOperacion(): ?string { return $this->codigoOperacion; }
    public function getEstadoPago(): EstadoPago { return $this->estadoPago; }
    public function getObservacion(): ?string { return $this->observacion; }
    public function getFechaPago(): ?string { return $this->fechaPago; }
    public function getVerificadoEn(): ?string { return $this->verificadoEn; }
    public function getMetodoNombre(): ?string { return $this->metodoNombre; }
}
