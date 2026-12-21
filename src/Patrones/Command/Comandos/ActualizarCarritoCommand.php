<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Excepciones\StockInsuficienteException;
use App\Excepciones\ValidacionException;
use App\Patrones\Command\ComandoAbstracto;
use App\Repositorios\CarritoRepository;
use App\Repositorios\ProductoRepository;

final class ActualizarCarritoCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly ProductoRepository $productoRepo,
        private readonly CarritoRepository $carritoRepo,
        private readonly int $productoId,
        private readonly int $nuevaCantidad,
        private readonly ?int $usuarioId = null
    ) {
    }

    protected function validarAntesDeEjecutar(): void
    {
        if ($this->productoId <= 0) {
            throw new ValidacionException('Identificador de producto inválido.');
        }
    }

    protected function procesar(): int
    {
        if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        if ($this->nuevaCantidad <= 0) {
            unset($_SESSION['carrito'][$this->productoId]);
            $this->carritoRepo->eliminarProducto(session_id(), $this->productoId);
            return array_sum($_SESSION['carrito']);
        }

        $producto = $this->productoRepo->obtenerPorId($this->productoId);
        if ($this->nuevaCantidad > $producto->getStock()) {
            throw new StockInsuficienteException(
                (int)$producto->getId(),
                $producto->getNombre(),
                $this->nuevaCantidad,
                $producto->getStock()
            );
        }

        $_SESSION['carrito'][$this->productoId] = $this->nuevaCantidad;
        $this->carritoRepo->guardarCantidad(session_id(), $this->productoId, $this->nuevaCantidad, $this->usuarioId);

        return array_sum($_SESSION['carrito']);
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Actualizar carrito producto #%d a cantidad %d', $this->productoId, $this->nuevaCantidad);
    }
}
