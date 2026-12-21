<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Patrones\Command\ComandoAbstracto;
use App\Patrones\Observer\Eventos\OfertaModificadaEvento;
use App\Patrones\Observer\GestorEventos;
use App\Repositorios\ProductoRepository;

final class DetenerOfertaCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly ProductoRepository $productoRepo,
        private readonly GestorEventos $eventos,
        private readonly int $productoId,
        private readonly ?int $usuarioId = null
    ) {
    }

    protected function procesar(): bool
    {
        $producto = $this->productoRepo->obtenerPorId($this->productoId);
        $producto->detenerOferta();
        $this->productoRepo->actualizarPrecioOferta($this->productoId, null);

        $this->eventos->notificar(new OfertaModificadaEvento(
            (int)$producto->getId(),
            $producto->getNombre(),
            null,
            null,
            $this->usuarioId
        ));

        return true;
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Detener oferta de producto #%d', $this->productoId);
    }
}
