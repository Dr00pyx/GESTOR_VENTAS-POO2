<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\Pago;
use App\Excepciones\EntidadNoEncontradaException;

final class PagoRepository extends RepositorioBase
{
    public function crear(Pago $pago): int
    {
        $this->prepararYEjecutar(
            'INSERT INTO pagos (pedido_id, metodo_pago_id, monto, codigo_operacion, estado_pago, observacion)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $pago->getPedidoId(),
                $pago->getMetodoPagoId(),
                $pago->getMonto(),
                $pago->getCodigoOperacion(),
                $pago->getEstadoPago()->value,
                $pago->getObservacion(),
            ]
        );
        $id = $this->ultimoId();
        $pago->asignarId($id);
        return $id;
    }

    public function obtenerPorId(int $id): Pago
    {
        $fila = $this->consultarFila(
            'SELECT pg.*, mp.nombre AS metodo_nombre
             FROM pagos pg
             INNER JOIN metodos_pago mp ON pg.metodo_pago_id = mp.id
             WHERE pg.id = ?',
            [$id]
        );
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Pago', $id);
        }
        return Pago::desdeArreglo($fila);
    }

    public function obtenerPorPedidoId(int $pedidoId): ?Pago
    {
        $fila = $this->consultarFila(
            'SELECT pg.*, mp.nombre AS metodo_nombre
             FROM pagos pg
             INNER JOIN metodos_pago mp ON pg.metodo_pago_id = mp.id
             WHERE pg.pedido_id = ?
             ORDER BY pg.id DESC LIMIT 1',
            [$pedidoId]
        );
        return $fila === null ? null : Pago::desdeArreglo($fila);
    }

    public function actualizar(Pago $pago): void
    {
        $this->prepararYEjecutar(
            'UPDATE pagos SET estado_pago = ?, observacion = ?, verificado_en = ? WHERE id = ?',
            [
                $pago->getEstadoPago()->value,
                $pago->getObservacion(),
                $pago->getVerificadoEn(),
                $pago->getId(),
            ]
        );
    }

    /** @return list<Pago> */
    public function obtenerTodos(): array
    {
        $filas = $this->consultarTodas(
            'SELECT pg.*, mp.nombre AS metodo_nombre
             FROM pagos pg
             INNER JOIN metodos_pago mp ON pg.metodo_pago_id = mp.id
             ORDER BY pg.id DESC'
        );
        return array_map([Pago::class, 'desdeArreglo'], $filas);
    }
}
