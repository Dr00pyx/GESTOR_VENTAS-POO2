<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\Pago;
use App\Dominio\Entidades\Pedido;
use App\Dominio\Entidades\PedidoDetalle;
use App\Excepciones\EntidadNoEncontradaException;

final class PedidoRepository extends RepositorioBase
{
    public function crear(Pedido $pedido): int
    {
        $this->prepararYEjecutar(
            'INSERT INTO pedidos (
                codigo_pedido, usuario_id, cliente_nombre, cliente_documento, cliente_telefono,
                cliente_correo, tipo_entrega, direccion_envio, cupon_codigo, subtotal, descuento,
                costo_envio, total, estado, notas
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $pedido->getCodigoPedido(),
                $pedido->getUsuarioId(),
                $pedido->getClienteNombre(),
                $pedido->getClienteDocumento(),
                $pedido->getClienteTelefono(),
                $pedido->getClienteCorreo(),
                $pedido->getTipoEntrega()->value,
                $pedido->getDireccionEnvio(),
                $pedido->getCuponCodigo(),
                $pedido->getSubtotal(),
                $pedido->getDescuento(),
                $pedido->getCostoEnvio(),
                $pedido->getTotal(),
                $pedido->getEstado()->value,
                $pedido->getNotas(),
            ]
        );
        $pedidoId = $this->ultimoId();
        $pedido->asignarId($pedidoId);

        foreach ($pedido->getDetalles() as $detalle) {
            $detalle->asignarPedidoId($pedidoId);
            $this->prepararYEjecutar(
                'INSERT INTO pedido_detalles (pedido_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?)',
                [
                    $pedidoId,
                    $detalle->getProductoId(),
                    $detalle->getCantidad(),
                    $detalle->getPrecioUnitario(),
                    $detalle->getSubtotal(),
                ]
            );
            $detalle->asignarId($this->ultimoId());
        }

        return $pedidoId;
    }

    public function obtenerPorId(int $id): Pedido
    {
        $fila = $this->consultarFila('SELECT * FROM pedidos WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Pedido', $id);
        }
        return $this->hidratarCompleto($fila);
    }

    public function obtenerPorCodigo(string $codigo): Pedido
    {
        $fila = $this->consultarFila('SELECT * FROM pedidos WHERE UPPER(codigo_pedido) = UPPER(?)', [trim($codigo)]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Pedido', $codigo);
        }
        return $this->hidratarCompleto($fila);
    }

    /** @return list<Pedido> */
    public function obtenerTodos(?string $estado = null): array
    {
        $sql = 'SELECT * FROM pedidos';
        $params = [];
        if ($estado !== null && $estado !== '') {
            $sql .= ' WHERE estado = ?';
            $params[] = $estado;
        }
        $sql .= ' ORDER BY id DESC';

        $filas = $this->consultarTodas($sql, $params);
        $pedidos = [];
        foreach ($filas as $fila) {
            $pedidos[] = $this->hidratarCompleto($fila);
        }
        return $pedidos;
    }

    public function actualizarEstado(int $pedidoId, string $estado): void
    {
        $this->prepararYEjecutar('UPDATE pedidos SET estado = ? WHERE id = ?', [$estado, $pedidoId]);
    }

    /** @return array{total_pedidos: int, pendientes: int, ingresos_totales: float} */
    public function obtenerMetricas(): array
    {
        $fila = $this->consultarFila(
            "SELECT
                COUNT(*) AS total_pedidos,
                SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) AS pendientes,
                COALESCE(SUM(CASE WHEN estado <> 'cancelado' THEN total ELSE 0 END), 0) AS ingresos_totales
             FROM pedidos"
        );
        return [
            'total_pedidos'    => (int)($fila['total_pedidos'] ?? 0),
            'pendientes'       => (int)($fila['pendientes'] ?? 0),
            'ingresos_totales' => (float)($fila['ingresos_totales'] ?? 0.0),
        ];
    }

    private function hidratarCompleto(array $filaPedido): Pedido
    {
        $pedido = Pedido::desdeArreglo($filaPedido);
        $pedidoId = (int)$pedido->getId();

        $filasDet = $this->consultarTodas(
            'SELECT d.*, p.nombre AS producto_nombre, p.sku AS producto_sku, p.imagen AS producto_imagen
             FROM pedido_detalles d
             INNER JOIN productos p ON d.producto_id = p.id
             WHERE d.pedido_id = ?
             ORDER BY d.id ASC',
            [$pedidoId]
        );
        $pedido->asignarDetalles(array_map([PedidoDetalle::class, 'desdeArreglo'], $filasDet));

        $filaPago = $this->consultarFila(
            'SELECT pg.*, mp.nombre AS metodo_nombre
             FROM pagos pg
             INNER JOIN metodos_pago mp ON pg.metodo_pago_id = mp.id
             WHERE pg.pedido_id = ?
             ORDER BY pg.id DESC LIMIT 1',
            [$pedidoId]
        );
        if ($filaPago !== null) {
            $pedido->asignarPago(Pago::desdeArreglo($filaPago));
        }

        return $pedido;
    }
}
