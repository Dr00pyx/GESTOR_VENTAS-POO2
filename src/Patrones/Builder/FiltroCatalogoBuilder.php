<?php
declare(strict_types=1);

namespace App\Patrones\Builder;

/**
 * Patrón Builder: construye de manera fluida los criterios de búsqueda y ordenamiento del catálogo.
 */
final class FiltroCatalogoBuilder
{
    private int $categoriaId = 0;
    private int $marcaId = 0;
    private string $filtro = '';
    private string $busqueda = '';
    private string $orden = 'reciente';
    private bool $soloConStock = true;
    private bool $soloActivos = true;
    private ?int $limite = null;

    public static function crear(): self
    {
        return new self();
    }

    public function deCategoria(int $categoriaId): self
    {
        $this->categoriaId = max(0, $categoriaId);
        return $this;
    }

    public function deMarca(int $marcaId): self
    {
        $this->marcaId = max(0, $marcaId);
        return $this;
    }

    public function conFiltroEspecial(string $filtro): self
    {
        $this->filtro = trim($filtro);
        return $this;
    }

    public function conBusqueda(string $busqueda): self
    {
        $this->busqueda = trim($busqueda);
        return $this;
    }

    public function ordenadoPor(string $orden): self
    {
        $this->orden = trim($orden);
        return $this;
    }

    public function incluirSinStock(bool $incluir = true): self
    {
        $this->soloConStock = !$incluir;
        return $this;
    }

    public function incluirInactivos(bool $incluir = true): self
    {
        $this->soloActivos = !$incluir;
        return $this;
    }

    public function conLimite(?int $limite): self
    {
        $this->limite = $limite !== null && $limite > 0 ? $limite : null;
        return $this;
    }

    public function construir(): FiltroCatalogo
    {
        return new FiltroCatalogo(
            $this->categoriaId,
            $this->marcaId,
            $this->filtro,
            $this->busqueda,
            $this->orden,
            $this->soloConStock,
            $this->soloActivos,
            $this->limite
        );
    }
}
