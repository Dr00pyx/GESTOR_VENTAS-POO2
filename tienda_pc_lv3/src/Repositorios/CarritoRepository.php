<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Excepciones\EntidadNoEncontradaException;

/**
 * Persiste el carrito tanto en la tabla `carrito` de MySQL/MariaDB como sincronizado con sesión PHP.
 */
final class CarritoRepository extends RepositorioBase
{
    /** @return array<int, int> Mapa [producto_id => cantidad] */
    public function obtenerCantidadesPorSesion(string $sessionId): array
    {
        $filas = $this->consultarTodas(
            'SELECT producto_id, cantidad FROM carrito WHERE session_id = ? ORDER BY id ASC',
            [$sessionId]
        );
        $mapa = [];
        foreach ($filas as $fila) {
            $mapa[(int)$fila['producto_id']] = (int)$fila['cantidad'];
        }
        return $mapa;
    }

    public function guardarCantidad(string $sessionId, int $productoId, int $cantidad, ?int $usuarioId = null): void
    {
        if ($cantidad <= 0) {
            $this->eliminarProducto($sessionId, $productoId);
            return;
        }

        $this->prepararYEjecutar(
            'INSERT INTO carrito (session_id, usuario_id, producto_id, cantidad)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad), usuario_id = COALESCE(VALUES(usuario_id), usuario_id)',
            [$sessionId, $usuarioId, $productoId, $cantidad]
        );
    }

    public function eliminarProducto(string $sessionId, int $productoId): void
    {
        $this->prepararYEjecutar(
            'DELETE FROM carrito WHERE session_id = ? AND producto_id = ?',
            [$sessionId, $productoId]
        );
    }

    public function vaciarSesion(string $sessionId): void
    {
        $this->prepararYEjecutar('DELETE FROM carrito WHERE session_id = ?', [$sessionId]);
    }

    public function obtenerPorId(int $id): object
    {
        throw new EntidadNoEncontradaException('Carrito', $id);
    }

    public function obtenerTodos(): array
    {
        return [];
    }
}
