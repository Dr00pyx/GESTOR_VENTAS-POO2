<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Eventos;

use App\Patrones\Observer\EventoBase;

final class PedidoCreadoEvento extends EventoBase
{
    public function __construct(
        int $pedidoId,
        string $codigoPedido,
        string $clienteNombre,
        float $total,
        string $metodoPago,
        ?int $usuarioId = null
    ) {
        parent::__construct('Pedido', $pedidoId, [
            'codigo_pedido'  => $codigoPedido,
            'cliente_nombre' => $clienteNombre,
            'total'          => $total,
            'metodo_pago'    => $metodoPago,
        ], $usuarioId);
    }

    public function obtenerNombre(): string { return 'pedido.creado'; }

    public function obtenerResumen(): string
    {
        return sprintf(
            'Pedido %s creado por %s (Total: S/ %.2f vía %s)',
            $this->datos['codigo_pedido'],
            $this->datos['cliente_nombre'],
            (float)$this->datos['total'],
            $this->datos['metodo_pago']
        );
    }
}
