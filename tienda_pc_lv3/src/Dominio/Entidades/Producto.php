<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

use App\Excepciones\StockInsuficienteException;
use App\Excepciones\ValidacionException;

/**
 * Entidad principal de Hardware / Componente de PC con invariantes de negocio encapsuladas.
 */
final class Producto extends EntidadBase
{
    public function __construct(
        ?int $id,
        private int $categoriaId,
        private int $marcaId,
        private ?string $codigoBarras,
        private string $sku,
        private string $nombre,
        private ?string $modelo,
        private string $color,
        private ?string $ventiladores,
        private ?string $especificaciones,
        private float $precio,
        private ?float $precioOferta,
        private int $stock,
        private int $stockMinimo = 5,
        private int $ventasTotales = 0,
        private bool $esNuevo = false,
        private bool $destacado = false,
        private string $imagen = 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600',
        private bool $activo = true,
        private ?string $marcaNombre = null,
        private ?string $categoriaNombre = null
    ) {
        parent::__construct($id);

        if ($precio <= 0) {
            throw new ValidacionException('El precio del producto debe ser mayor a cero.', ['precio' => 'Debe ser mayor a 0']);
        }
        if ($stock < 0) {
            throw new ValidacionException('El stock no puede ser negativo.', ['stock' => 'No puede ser negativo']);
        }
        if (trim($sku) === '' || trim($nombre) === '') {
            throw new ValidacionException('El SKU y el nombre comercial son obligatorios.');
        }
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (int)$fila['categoria_id'],
            (int)$fila['marca_id'],
            $fila['codigo_barras'] ?? null,
            (string)$fila['sku'],
            (string)$fila['nombre'],
            $fila['modelo'] ?? null,
            (string)($fila['color'] ?? 'Negro'),
            $fila['ventiladores'] ?? null,
            $fila['especificaciones'] ?? null,
            (float)$fila['precio'],
            isset($fila['precio_oferta']) && $fila['precio_oferta'] !== null ? (float)$fila['precio_oferta'] : null,
            (int)$fila['stock'],
            (int)($fila['stock_minimo'] ?? 5),
            (int)($fila['ventas_totales'] ?? 0),
            (bool)($fila['es_nuevo'] ?? false),
            (bool)($fila['destacado'] ?? false),
            (string)($fila['imagen'] ?? 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),
            (bool)($fila['activo'] ?? true),
            $fila['marca'] ?? ($fila['marca_nombre'] ?? null),
            $fila['categoria'] ?? ($fila['categoria_nombre'] ?? null)
        );
    }

    public function tieneOferta(): bool
    {
        return $this->precioOferta !== null && $this->precioOferta > 0 && $this->precioOferta < $this->precio;
    }

    public function obtenerPrecioFinal(): float
    {
        return $this->tieneOferta() ? (float)$this->precioOferta : $this->precio;
    }

    public function obtenerPorcentajeDescuento(): int
    {
        if (!$this->tieneOferta()) {
            return 0;
        }
        return (int)round((($this->precio - (float)$this->precioOferta) / $this->precio) * 100);
    }

    public function descontarStock(int $cantidad): void
    {
        if ($cantidad <= 0) {
            throw new ValidacionException('La cantidad a descontar debe ser mayor a cero.');
        }
        if ($cantidad > $this->stock) {
            throw new StockInsuficienteException(
                (int)($this->id ?? 0),
                $this->nombre,
                $cantidad,
                $this->stock
            );
        }
        $this->stock -= $cantidad;
        $this->ventasTotales += $cantidad;
    }

    public function devolverStock(int $cantidad): void
    {
        if ($cantidad <= 0) {
            throw new ValidacionException('La cantidad a devolver debe ser mayor a cero.');
        }
        $this->stock += $cantidad;
        $this->ventasTotales = max(0, $this->ventasTotales - $cantidad);
    }

    public function ajustarStock(int $delta): int
    {
        $nuevo = $this->stock + $delta;
        if ($nuevo < 0) {
            throw new StockInsuficienteException(
                (int)($this->id ?? 0),
                $this->nombre,
                abs($delta),
                $this->stock
            );
        }
        $this->stock = $nuevo;
        return $this->stock;
    }

    public function estaStockBajo(): bool
    {
        return $this->stock <= $this->stockMinimo;
    }

    public function aplicarDescuentoPorcentaje(int $porcentaje): float
    {
        if ($porcentaje < 1 || $porcentaje > 90) {
            throw new ValidacionException('El porcentaje de oferta debe estar entre 1% y 90%.');
        }
        $this->precioOferta = round($this->precio * (1 - ($porcentaje / 100)), 2);
        return $this->precioOferta;
    }

    public function detenerOferta(): void
    {
        $this->precioOferta = null;
    }

    public function actualizarImagen(string $ruta): void
    {
        $this->imagen = $ruta;
    }

    public function getCategoriaId(): int { return $this->categoriaId; }
    public function getMarcaId(): int { return $this->marcaId; }
    public function getCodigoBarras(): ?string { return $this->codigoBarras; }
    public function getSku(): string { return $this->sku; }
    public function getNombre(): string { return $this->nombre; }
    public function getModelo(): ?string { return $this->modelo; }
    public function getColor(): string { return $this->color; }
    public function getVentiladores(): ?string { return $this->ventiladores; }
    public function getEspecificaciones(): ?string { return $this->especificaciones; }
    public function getPrecio(): float { return $this->precio; }
    public function getPrecioOferta(): ?float { return $this->precioOferta; }
    public function getStock(): int { return $this->stock; }
    public function getStockMinimo(): int { return $this->stockMinimo; }
    public function getVentasTotales(): int { return $this->ventasTotales; }
    public function esNuevo(): bool { return $this->esNuevo; }
    public function esDestacado(): bool { return $this->destacado; }
    public function getImagen(): string { return $this->imagen; }
    public function estaActivo(): bool { return $this->activo; }
    public function getMarcaNombre(): ?string { return $this->marcaNombre; }
    public function getCategoriaNombre(): ?string { return $this->categoriaNombre; }
}
