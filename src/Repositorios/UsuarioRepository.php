<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\Usuario;
use App\Excepciones\EntidadNoEncontradaException;

final class UsuarioRepository extends RepositorioBase
{
    public function buscarPorUsuario(string $usuario): ?Usuario
    {
        $fila = $this->consultarFila(
            'SELECT * FROM usuarios WHERE usuario = ? AND activo = 1 LIMIT 1',
            [trim($usuario)]
        );
        return $fila === null ? null : Usuario::desdeArreglo($fila);
    }

    public function obtenerPorId(int $id): Usuario
    {
        $fila = $this->consultarFila('SELECT * FROM usuarios WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Usuario', $id);
        }
        return Usuario::desdeArreglo($fila);
    }

    /** @return list<Usuario> */
    public function obtenerTodos(): array
    {
        $filas = $this->consultarTodas('SELECT * FROM usuarios ORDER BY id ASC');
        return array_map([Usuario::class, 'desdeArreglo'], $filas);
    }

    public function actualizarHashPassword(int $id, string $hash): void
    {
        $this->prepararYEjecutar('UPDATE usuarios SET password = ? WHERE id = ?', [$hash, $id]);
    }
}
