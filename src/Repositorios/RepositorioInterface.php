<?php
declare(strict_types=1);

namespace App\Repositorios;

interface RepositorioInterface
{
    public function obtenerPorId(int $id): object;

    /** @return list<object> */
    public function obtenerTodos(): array;
}
