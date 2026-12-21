<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Core\ConexionBD;
use App\Dominio\Entidades\Pedido;
use App\Enums\EstadoPedido;
use App\Enums\TipoMovimientoStock;
use App\Patrones\Command\ComandoAbstracto;
use App\Patrones\Observer\Eventos\EstadoPedidoCambiadoEvento;
use App\Patrones\Observer\Eventos\StockActualizadoEvento;
use App\Patrones\Observer\GestorEventos;
use App\Repositorios\PedidoRepository;
use App\Repositorios\ProductoRepository;

/**
 * Cambia el estado de un pedido validando su máquina de estados y repone stock si es cancelado.
 */
final class CambiarEstadoPedidoCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly ConexionBD $conexion,
        private readonly PedidoRepository $pedidoRepo,
        private readonly ProductoRepository $productoRepo,
        private readonly GestorEventos $eventos,
        private readonly int $pedidoId,
        private readonly EstadoPedido $nuevoEstado,
        private readonly ?int $usuarioId = null
    ) {
    }

    protected function procesar(): Pedido
    {
        return $this->conexion->ejecutarEnTransaccion(function (): Pedido {
            $pedido = $this->pedidoRepo->obtenerPorId($this->pedidoId);
            $estadoAnterior = $pedido->getEstado();

            if ($estadoAnterior === $this->nuevoEstado) {
                return $pedido;
            }

            $pedido->cambiarEstado($this->nuevoEstado);
            $this->pedidoRepo->actualizarEstado($this->pedidoId, $this->nuevoEstado->value);

            // Si se cancela el pedido, devolver stock automáticamente al inventario
            if ($this->nuevoEstado === EstadoPedido::Cancelado) {
                foreach ($pedido->getDetalles() as $detalle) {
                    $producto = $this->productoRepo->obtenerParaActualizar($detalle->getProductoId());
                    $stockAnt = $producto->getStock();
                    $producto->devolverStock($detalle->getCantidad());
                    $this->productoRepo->actualizarStockYVentas($producto);

                    $this->eventos->notificar(new StockActualizadoEvento(
                        (int)$producto->getId(),
                        $producto->getNombre(),
                        TipoMovimientoStock::DevolucionCancelacion,
                        $detalle->getCantidad(),
                        $stockAnt,
                        $producto->getStock(),
                        $pedido->getCodigoPedido(),
                        'Devolución automática por cancelación de ' . $pedido->getCodigoPedido(),
                        $this->usuarioId
                    ));
                }
            }

            $this->eventos->notificar(new EstadoPedidoCambiadoEvento(
                (int)$pedido->getId(),
                $pedido->getCodigoPedido(),
                $estadoAnterior->value,
                $this->nuevoEstado->value,
                $this->usuarioId
            ));

            return $pedido;
        });
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Cambiar estado pedido #%d a %s', $this->pedidoId, $this->nuevoEstado->etiqueta());
    }
}
