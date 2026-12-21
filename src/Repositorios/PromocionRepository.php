<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\Promocion;
use App\Excepciones\EntidadNoEncontradaException;

final class PromocionRepository extends RepositorioBase
{
    public function buscarPorCodigo(string $codigo): ?Promocion
    {
        $fila = $this->consultarFila('SELECT * FROM promociones WHERE UPPER(codigo_cupon) = UPPER(?) LIMIT 1', [trim($codigo)]);
        return $fila === null ? null : Promocion::desdeArreglo($fila);
    }

    /** @return list<Promocion> */
    public function obtenerTodos(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM promociones ORDER BY id DESC');
        return array_map([Promocion::class, 'desdeArreglo'], $filas);
    }

    public function obtenerPorId(int $id): Promocion
    {
        $fila = $this->consultarFila('SELECT * FROM promociones WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Promoción', $id);
        }
        return Promocion::desdeArreglo($fila);
    }
}
