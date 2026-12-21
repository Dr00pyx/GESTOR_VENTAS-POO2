<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Dominio\Entidades\Banner;
use App\Patrones\Command\ComandoAbstracto;
use App\Repositorios\BannerRepository;
use App\Servicios\GestorArchivos;

final class CrearBannerCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly BannerRepository $bannerRepo,
        private readonly GestorArchivos $gestorArchivos,
        private readonly string $posicion,
        private readonly ?string $etiqueta,
        private readonly string $titulo,
        private readonly ?string $subtitulo,
        private readonly ?float $precioDestacado,
        private readonly string $enlace,
        private readonly int $orden,
        private readonly ?array $archivoImagen = null,
        private readonly string $imagenUrlDefault = 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?w=800'
    ) {
    }

    protected function procesar(): Banner
    {
        $rutaImg = $this->imagenUrlDefault;
        if ($this->archivoImagen !== null && ($this->archivoImagen['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $prefijo = $this->posicion === 'combo_doble' ? 'combo' : 'banner';
            $rutaImg = $this->gestorArchivos->subirImagen($this->archivoImagen, $prefijo);
        }

        $banner = new Banner(
            null,
            $this->posicion,
            $this->etiqueta,
            $this->titulo,
            $this->subtitulo,
            $this->precioDestacado,
            $rutaImg,
            $this->enlace ?: 'productos.php',
            max(1, $this->orden),
            true
        );

        $this->bannerRepo->crear($banner);
        return $banner;
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Publicar %s "%s"', $this->posicion, $this->titulo);
    }
}
