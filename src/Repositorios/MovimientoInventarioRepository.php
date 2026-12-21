<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\MovimientoInventario;
use App\Excepciones\EntidadNoEncontradaException;

final class MovimientoInventarioRepository extends RepositorioBase
{
    public function registrar(MovimientoInventario $mov): int
    {
        $this->prepararYEjecutar(
            'INSERT INTO movimientos_inventario (
                producto_id, usuario_id, tipo, cantidad, stock_anterior, stock_nuevo, referencia, observacion
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $mov->getProductoId(),
                $mov->getUsuarioId(),
                $mov->getTipo()->value,
                $mov->getCantidad(),
                $mov->getStockAnterior(),
                $mov->getStockNuevo(),
                $mov->getReferencia(),
                $mov->getObservacion(),
            ]
        );
        $id = $this->ultimoId();
        $mov->asignarId($id);
        return $id;
    }

    /** @return list<MovimientoInventario> */
    public function obtenerRecientes(int $limite = 80): array
    {
        $filas = $this->consultarTodas(
            'SELECT m.*, p.nombre AS producto_nombre, u.nombre_completo AS usuario_nombre
             FROM movimientos_inventario m
             INNER JOIN productos p ON m.producto_id = p.id
             LEFT JOIN usuarios u ON m.usuario_id = u.id
             ORDER BY m.id DESC
             LIMIT ' . max(1, (int)$limite)
        );
        return array_map([MovimientoInventario::class, 'desdeArreglo'], $filas);
    }

    public function obtenerPorId(int $id): MovimientoInventario
    {
        $fila = $this->consultarFila('SELECT * FROM movimientos_inventario WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Movimiento de Inventario', $id);
        }
        return MovimientoInventario::desdeArreglo($fila);
    }

    /** @return list<MovimientoInventario> */
    public function obtenerTodos(): array
    {
        return $this->obtenerRecientes(200);
    }
}
