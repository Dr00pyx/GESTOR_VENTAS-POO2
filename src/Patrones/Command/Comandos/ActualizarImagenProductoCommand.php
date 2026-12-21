<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Patrones\Command\ComandoAbstracto;
use App\Repositorios\ProductoRepository;
use App\Servicios\GestorArchivos;

final class ActualizarImagenProductoCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly ProductoRepository $productoRepo,
        private readonly GestorArchivos $gestorArchivos,
        private readonly int $productoId,
        private readonly array $archivoFoto
    ) {
    }

    protected function procesar(): string
    {
        $this->productoRepo->obtenerPorId($this->productoId);
        $ruta = $this->gestorArchivos->subirImagen($this->archivoFoto, 'prod_' . $this->productoId);
        $this->productoRepo->actualizarImagen($this->productoId, $ruta);
        return $ruta;
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Actualizar fotografía del producto #%d', $this->productoId);
    }
}
