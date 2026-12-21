<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Excepciones\StockInsuficienteException;
use App\Excepciones\ValidacionException;
use App\Patrones\Command\ComandoAbstracto;
use App\Repositorios\CarritoRepository;
use App\Repositorios\ProductoRepository;

final class AgregarAlCarritoCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly ProductoRepository $productoRepo,
        private readonly CarritoRepository $carritoRepo,
        private readonly int $productoId,
        private readonly int $cantidadAgregar = 1,
        private readonly ?int $usuarioId = null
    ) {
    }

    protected function validarAntesDeEjecutar(): void
    {
        if ($this->productoId <= 0 || $this->cantidadAgregar <= 0) {
            throw new ValidacionException('El producto o la cantidad indicada no es válida.');
        }
    }

    /** @return array{ok: true, total_items: int, producto: string, cantidad_actual: int} */
    protected function procesar(): array
    {
        $producto = $this->productoRepo->obtenerPorId($this->productoId);
        if (!$producto->estaActivo() || $producto->getStock() <= 0) {
            throw new StockInsuficienteException(
                (int)$producto->getId(),
                $producto->getNombre(),
                $this->cantidadAgregar,
                $producto->getStock()
            );
        }

        if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        $actual = (int)($_SESSION['carrito'][$this->productoId] ?? 0);
        $nuevaCantidad = $actual + $this->cantidadAgregar;

        if ($nuevaCantidad > $producto->getStock()) {
            throw new StockInsuficienteException(
                (int)$producto->getId(),
                $producto->getNombre(),
                $nuevaCantidad,
                $producto->getStock()
            );
        }

        $_SESSION['carrito'][$this->productoId] = $nuevaCantidad;
        $this->carritoRepo->guardarCantidad(session_id(), $this->productoId, $nuevaCantidad, $this->usuarioId);

        return [
            'ok'              => true,
            'total_items'     => array_sum($_SESSION['carrito']),
            'producto'        => $producto->getNombre(),
            'cantidad_actual' => $nuevaCantidad,
        ];
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Agregar producto #%d (+%d) al carrito', $this->productoId, $this->cantidadAgregar);
    }
}
