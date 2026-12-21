<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Patrones\Command\ComandoAbstracto;
use App\Patrones\Observer\Eventos\OfertaModificadaEvento;
use App\Patrones\Observer\GestorEventos;
use App\Repositorios\ProductoRepository;

final class ActivarOfertaCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly ProductoRepository $productoRepo,
        private readonly GestorEventos $eventos,
        private readonly int $productoId,
        private readonly int $porcentaje,
        private readonly ?int $usuarioId = null
    ) {
    }

    protected function procesar(): float
    {
        $producto = $this->productoRepo->obtenerPorId($this->productoId);
        $precioOferta = $producto->aplicarDescuentoPorcentaje($this->porcentaje);
        $this->productoRepo->actualizarPrecioOferta($this->productoId, $precioOferta);

        $this->eventos->notificar(new OfertaModificadaEvento(
            (int)$producto->getId(),
            $producto->getNombre(),
            $precioOferta,
            $this->porcentaje,
            $this->usuarioId
        ));

        return $precioOferta;
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Activar oferta %d%% en producto #%d', $this->porcentaje, $this->productoId);
    }
}
