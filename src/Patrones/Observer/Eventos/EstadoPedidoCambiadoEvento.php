<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Eventos;

use App\Patrones\Observer\EventoBase;

final class EstadoPedidoCambiadoEvento extends EventoBase
{
    public function __construct(
        int $pedidoId,
        string $codigoPedido,
        string $estadoAnterior,
        string $estadoNuevo,
        ?int $usuarioId = null
    ) {
        parent::__construct('Pedido', $pedidoId, [
            'codigo_pedido'   => $codigoPedido,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo'    => $estadoNuevo,
        ], $usuarioId);
    }

    public function obtenerNombre(): string { return 'pedido.estado_cambiado'; }

    public function obtenerResumen(): string
    {
        return sprintf(
            'Pedido %s cambió de estado "%s" a "%s".',
            $this->datos['codigo_pedido'],
            $this->datos['estado_anterior'],
            $this->datos['estado_nuevo']
        );
    }
}
