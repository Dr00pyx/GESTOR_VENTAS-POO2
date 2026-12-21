<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\MetodoPago;
use App\Excepciones\EntidadNoEncontradaException;

final class MetodoPagoRepository extends RepositorioBase
{
    /** @return list<MetodoPago> */
    public function obtenerActivos(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM metodos_pago WHERE activo = 1 ORDER BY id ASC');
        return array_map([MetodoPago::class, 'desdeArreglo'], $filas);
    }

    /** @return list<MetodoPago> */
    public function obtenerTodos(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM metodos_pago ORDER BY id ASC');
        return array_map([MetodoPago::class, 'desdeArreglo'], $filas);
    }

    public function obtenerPorId(int $id): MetodoPago
    {
        $fila = $this->consultarFila('SELECT * FROM metodos_pago WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Método de Pago', $id);
        }
        return MetodoPago::desdeArreglo($fila);
    }
}
