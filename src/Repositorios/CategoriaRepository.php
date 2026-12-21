<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\Categoria;
use App\Excepciones\EntidadNoEncontradaException;

final class CategoriaRepository extends RepositorioBase
{
    /** @return list<Categoria> */
    public function obtenerActivas(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM categorias WHERE activo = 1 ORDER BY orden ASC, nombre ASC');
        return array_map([Categoria::class, 'desdeArreglo'], $filas);
    }

    /** @return list<Categoria> */
    public function obtenerTodos(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM categorias ORDER BY orden ASC, nombre ASC');
        return array_map([Categoria::class, 'desdeArreglo'], $filas);
    }

    public function obtenerPorId(int $id): Categoria
    {
        $fila = $this->consultarFila('SELECT * FROM categorias WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Categoría', $id);
        }
        return Categoria::desdeArreglo($fila);
    }
}
