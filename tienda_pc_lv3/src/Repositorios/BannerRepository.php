<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\Banner;
use App\Excepciones\EntidadNoEncontradaException;

final class BannerRepository extends RepositorioBase
{
    /** @return list<Banner> */
    public function obtenerActivos(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM banners WHERE activo = 1 ORDER BY orden ASC, id DESC');
        return array_map([Banner::class, 'desdeArreglo'], $filas);
    }

    /** @return list<Banner> */
    public function obtenerPorPosicion(string $posicion): array
    {
        $filas = $this->consultarTodas('SELECT * FROM banners WHERE posicion = ? ORDER BY orden ASC, id DESC', [$posicion]);
        return array_map([Banner::class, 'desdeArreglo'], $filas);
    }

    /** @return list<Banner> */
    public function obtenerTodos(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM banners ORDER BY posicion ASC, orden ASC, id DESC');
        return array_map([Banner::class, 'desdeArreglo'], $filas);
    }

    public function obtenerPorId(int $id): Banner
    {
        $fila = $this->consultarFila('SELECT * FROM banners WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Banner', $id);
        }
        return Banner::desdeArreglo($fila);
    }

    public function crear(Banner $banner): int
    {
        $this->prepararYEjecutar(
            'INSERT INTO banners (posicion, etiqueta, titulo, subtitulo, precio_destacado, imagen, enlace, orden, activo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $banner->getPosicion(),
                $banner->getEtiqueta(),
                $banner->getTitulo(),
                $banner->getSubtitulo(),
                $banner->getPrecioDestacado(),
                $banner->getImagen(),
                $banner->getEnlace(),
                $banner->getOrden(),
                $banner->estaActivo() ? 1 : 0,
            ]
        );
        $id = $this->ultimoId();
        $banner->asignarId($id);
        return $id;
    }

    public function alternarActivo(int $id): void
    {
        $banner = $this->obtenerPorId($id);
        $nuevo = $banner->estaActivo() ? 0 : 1;
        $this->prepararYEjecutar('UPDATE banners SET activo = ? WHERE id = ?', [$nuevo, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->obtenerPorId($id);
        $this->prepararYEjecutar('DELETE FROM banners WHERE id = ?', [$id]);
    }
}
