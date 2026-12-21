<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Core\ConexionBD;
use App\Dominio\Entidades\Pago;
use App\Enums\EstadoPedido;
use App\Patrones\Command\ComandoAbstracto;
use App\Patrones\Observer\Eventos\EstadoPedidoCambiadoEvento;
use App\Patrones\Observer\GestorEventos;
use App\Repositorios\PagoRepository;
use App\Repositorios\PedidoRepository;

final class VerificarPagoCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly ConexionBD $conexion,
        private readonly PagoRepository $pagoRepo,
        private readonly PedidoRepository $pedidoRepo,
        private readonly GestorEventos $eventos,
        private readonly int $pagoId,
        private readonly bool $aprobar,
        private readonly ?string $observacion = null,
        private readonly ?int $usuarioId = null
    ) {
    }

    protected function procesar(): Pago
    {
        return $this->conexion->ejecutarEnTransaccion(function (): Pago {
            $pago = $this->pagoRepo->obtenerPorId($this->pagoId);

            if ($this->aprobar) {
                $pago->verificar($this->observacion ?? 'Pago verificado por administración');
            } else {
                $pago->rechazar($this->observacion ?? 'Operación no encontrada o rechazada');
            }

            $this->pagoRepo->actualizar($pago);

            if ($this->aprobar) {
                $pedido = $this->pedidoRepo->obtenerPorId($pago->getPedidoId());
                if ($pedido->getEstado() === EstadoPedido::Pendiente) {
                    $estadoAnt = $pedido->getEstado()->value;
                    $pedido->cambiarEstado(EstadoPedido::Pagado);
                    $this->pedidoRepo->actualizarEstado((int)$pedido->getId(), EstadoPedido::Pagado->value);

                    $this->eventos->notificar(new EstadoPedidoCambiadoEvento(
                        (int)$pedido->getId(),
                        $pedido->getCodigoPedido(),
                        $estadoAnt,
                        EstadoPedido::Pagado->value,
                        $this->usuarioId
                    ));
                }
            }

            return $pago;
        });
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('%s pago #%d', $this->aprobar ? 'Verificar' : 'Rechazar', $this->pagoId);
    }
}
