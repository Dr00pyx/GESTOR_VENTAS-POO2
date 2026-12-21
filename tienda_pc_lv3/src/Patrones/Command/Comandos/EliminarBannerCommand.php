<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Patrones\Command\ComandoAbstracto;
use App\Repositorios\BannerRepository;

final class EliminarBannerCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly BannerRepository $bannerRepo,
        private readonly int $bannerId
    ) {
    }

    protected function procesar(): bool
    {
        $this->bannerRepo->eliminar($this->bannerId);
        return true;
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Eliminar banner/combo #%d', $this->bannerId);
    }
}
