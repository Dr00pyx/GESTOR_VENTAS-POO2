<?php
declare(strict_types=1);

namespace App\Patrones\Observer\Observadores;

use App\Dominio\Entidades\MovimientoInventario;
use App\Enums\TipoMovimientoStock;
use App\Patrones\Observer\EventoDominioInterface;
use App\Patrones\Observer\ObservadorInterface;
use App\Repositorios\MovimientoInventarioRepository;

/**
 * Observador concreto: registra cada variación de stock en el Kardex (`movimientos_inventario`).
 */
final class KardexInventarioObserver implements ObservadorInterface
{
    public function __construct(
        private readonly MovimientoInventarioRepository $movimientoRepo
    ) {
    }

    public function eventosSuscritos(): array
    {
        return ['stock.actualizado'];
    }

    public function actualizar(EventoDominioInterface $evento): void
    {
        $d = $evento->obtenerDatos();
        $movimiento = new MovimientoInventario(
            null,
            (int)$d['producto_id'],
            $evento->obtenerUsuarioId(),
            TipoMovimientoStock::from((string)$d['tipo_movimiento']),
            (int)$d['cantidad'],
            (int)$d['stock_anterior'],
            (int)$d['stock_nuevo'],
            isset($d['referencia']) ? (string)$d['referencia'] : null,
            (string)($d['observacion'] ?? '')
        );
        $this->movimientoRepo->registrar($movimiento);
    }
}
