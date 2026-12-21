<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Eventos;

use App\Patrones\Observer\EventoBase;

final class OfertaModificadaEvento extends EventoBase
{
    public function __construct(
        int $productoId,
        string $productoNombre,
        ?float $precioOferta,
        ?int $porcentaje,
        ?int $usuarioId = null
    ) {
        parent::__construct('Producto', $productoId, [
            'producto_nombre' => $productoNombre,
            'precio_oferta'   => $precioOferta,
            'porcentaje'      => $porcentaje,
        ], $usuarioId);
    }

    public function obtenerNombre(): string { return 'oferta.modificada'; }

    public function obtenerResumen(): string
    {
        if ($this->datos['precio_oferta'] === null) {
            return sprintf('Oferta desactivada para "%s".', $this->datos['producto_nombre']);
        }
        return sprintf(
            'Oferta del %d%% activada para "%s" (Precio oferta: S/ %.2f).',
            (int)$this->datos['porcentaje'],
            $this->datos['producto_nombre'],
            (float)$this->datos['precio_oferta']
        );
    }
}
