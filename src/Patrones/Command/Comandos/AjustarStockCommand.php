<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Core\ConexionBD;
use App\Enums\TipoMovimientoStock;
use App\Excepciones\ValidacionException;
use App\Patrones\Command\ComandoAbstracto;
use App\Patrones\Command\ComandoReversibleInterface;
use App\Patrones\Observer\Eventos\StockActualizadoEvento;
use App\Patrones\Observer\Eventos\StockBajoEvento;
use App\Patrones\Observer\GestorEventos;
use App\Repositorios\ProductoRepository;

/**
 * Comando reversible (Command + Memento): ajusta el stock de un producto y permite deshacer el último ajuste.
 */
final class AjustarStockCommand extends ComandoAbstracto implements ComandoReversibleInterface
{
    public function __construct(
        private readonly ConexionBD $conexion,
        private readonly ProductoRepository $productoRepo,
        private readonly GestorEventos $eventos,
        private readonly int $productoId,
        private readonly int $delta,
        private readonly ?int $usuarioId = null,
        private readonly string $motivo = 'Ajuste manual desde panel administrativo'
    ) {
    }

    protected function validarAntesDeEjecutar(): void
    {
        if ($this->productoId <= 0 || $this->delta === 0) {
            throw new ValidacionException('Debes indicar un producto válido y un ajuste distinto de 0.');
        }
    }

    protected function procesar(): int
    {
        return $this->aplicarCambio($this->delta, $this->motivo);
    }

    public function deshacer(): int
    {
        return $this->aplicarCambio(-$this->delta, 'Reversión (Deshacer) de ajuste manual anterior');
    }

    public function exportarMemento(): array
    {
        return [
            'producto_id' => $this->productoId,
            'delta'       => $this->delta,
            'usuario_id'  => $this->usuarioId,
            'motivo'      => $this->motivo,
        ];
    }

    private function aplicarCambio(int $variacion, string $observacion): int
    {
        return $this->conexion->ejecutarEnTransaccion(function () use ($variacion, $observacion): int {
            $producto = $this->productoRepo->obtenerParaActualizar($this->productoId);
            $stockAnterior = $producto->getStock();
            $stockNuevo = $producto->ajustarStock($variacion);

            $this->productoRepo->actualizarStockYVentas($producto);

            $this->eventos->notificar(new StockActualizadoEvento(
                (int)$producto->getId(),
                $producto->getNombre(),
                TipoMovimientoStock::AjusteManual,
                abs($variacion),
                $stockAnterior,
                $stockNuevo,
                null,
                $observacion,
                $this->usuarioId
            ));

            if ($variacion < 0 && $producto->estaStockBajo()) {
                $this->eventos->notificar(new StockBajoEvento(
                    (int)$producto->getId(),
                    $producto->getSku(),
                    $producto->getNombre(),
                    $stockNuevo,
                    $producto->getStockMinimo(),
                    $this->usuarioId
                ));
            }

            return $stockNuevo;
        });
    }

    public function obtenerDescripcion(): string
    {
        $signo = $this->delta >= 0 ? '+' . $this->delta : (string)$this->delta;
        return sprintf('Ajuste stock producto #%d (%s uds.)', $this->productoId, $signo);
    }
}
