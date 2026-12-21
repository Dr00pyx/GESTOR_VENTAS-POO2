<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Eventos;

use App\Patrones\Observer\EventoBase;

final class ProductoCreadoEvento extends EventoBase
{
    public function __construct(
        int $productoId,
        string $sku,
        string $nombre,
        float $precio,
        int $stockInicial,
        ?int $usuarioId = null
    ) {
        parent::__construct('Producto', $productoId, [
            'sku'           => $sku,
            'nombre'        => $nombre,
            'precio'        => $precio,
            'stock_inicial' => $stockInicial,
        ], $usuarioId);
    }

    public function obtenerNombre(): string { return 'producto.creado'; }

    public function obtenerResumen(): string
    {
        return sprintf(
            'Nuevo componente registrado: "%s" [%s] a S/ %.2f (Stock inicial: %d).',
            $this->datos['nombre'],
            $this->datos['sku'],
            (float)$this->datos['precio'],
            $this->datos['stock_inicial']
        );
    }
}
