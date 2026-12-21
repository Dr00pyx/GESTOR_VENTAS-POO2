<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Patrones\Command\ComandoAbstracto;
use App\Repositorios\CarritoRepository;

final class VaciarCarritoCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly CarritoRepository $carritoRepo
    ) {
    }

    protected function procesar(): bool
    {
        $_SESSION['carrito'] = [];
        unset($_SESSION['cupon']);
        $this->carritoRepo->vaciarSesion(session_id());
        return true;
    }

    public function obtenerDescripcion(): string
    {
        return 'Vaciar todos los ítems del carrito';
    }
}
