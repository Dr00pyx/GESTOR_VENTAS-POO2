<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\Marca;
use App\Excepciones\EntidadNoEncontradaException;

final class MarcaRepository extends RepositorioBase
{
    /** @return list<Marca> */
    public function obtenerActivas(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM marcas WHERE activo = 1 ORDER BY nombre ASC');
        return array_map([Marca::class, 'desdeArreglo'], $filas);
    }

    /** @return list<Marca> */
    public function obtenerTodos(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM marcas ORDER BY nombre ASC');
        return array_map([Marca::class, 'desdeArreglo'], $filas);
    }

    public function obtenerPorId(int $id): Marca
    {
        $fila = $this->consultarFila('SELECT * FROM marcas WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Marca', $id);
        }
        return Marca::desdeArreglo($fila);
    }
}
