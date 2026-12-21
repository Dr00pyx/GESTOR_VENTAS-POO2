<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\Producto;
use App\Excepciones\EntidadNoEncontradaException;
use App\Patrones\Builder\FiltroCatalogo;

final class ProductoRepository extends RepositorioBase
{
    /** @return list<Producto> */
    public function buscarCatalogo(FiltroCatalogo $filtro): array
    {
        $where = [];
        $params = [];

        if ($filtro->soloActivos) {
            $where[] = 'p.activo = 1';
        }
        if ($filtro->soloConStock) {
            $where[] = 'p.stock > 0';
        }
        if ($filtro->categoriaId > 0) {
            $where[] = 'p.categoria_id = ?';
            $params[] = $filtro->categoriaId;
        }
        if ($filtro->marcaId > 0) {
            $where[] = 'p.marca_id = ?';
            $params[] = $filtro->marcaId;
        }

        if ($filtro->filtro === 'ofertas') {
            $where[] = 'p.precio_oferta IS NOT NULL AND p.precio_oferta < p.precio';
        } elseif ($filtro->filtro === 'nuevo') {
            $where[] = 'p.es_nuevo = 1';
        } elseif ($filtro->filtro === 'destacado') {
            $where[] = 'p.destacado = 1';
        }

        if ($filtro->busqueda !== '') {
            $termino = '%' . $filtro->busqueda . '%';
            $where[] = '(p.nombre LIKE ? OR p.modelo LIKE ? OR p.sku LIKE ? OR p.codigo_barras LIKE ? OR m.nombre LIKE ?)';
            array_push($params, $termino, $termino, $termino, $termino, $termino);
        }

        $clausulaWhere = empty($where) ? '1=1' : implode(' AND ', $where);

        $ordenSql = match ($filtro->orden) {
            'precio_asc'  => 'COALESCE(p.precio_oferta, p.precio) ASC',
            'precio_desc' => 'COALESCE(p.precio_oferta, p.precio) DESC',
            'stock_desc'  => 'p.stock DESC, p.nombre ASC',
            'mas_vendido' => 'p.ventas_totales DESC, p.id DESC',
            'nombre_asc'  => 'p.nombre ASC',
            default       => 'p.stock DESC, p.id DESC',
        };

        $sql = "SELECT p.*, m.nombre AS marca, c.nombre AS categoria
                FROM productos p
                INNER JOIN marcas m ON p.marca_id = m.id
                INNER JOIN categorias c ON p.categoria_id = c.id
                WHERE {$clausulaWhere}
                ORDER BY {$ordenSql}";

        if ($filtro->limite !== null) {
            $sql .= ' LIMIT ' . (int)$filtro->limite;
        }

        return array_map([Producto::class, 'desdeArreglo'], $this->consultarTodas($sql, $params));
    }

    /** @return list<Producto> */
    public function obtenerTodos(): array
    {
        $filas = $this->consultarTodas(
            'SELECT p.*, m.nombre AS marca, c.nombre AS categoria
             FROM productos p
             INNER JOIN marcas m ON p.marca_id = m.id
             INNER JOIN categorias c ON p.categoria_id = c.id
             ORDER BY c.orden ASC, p.nombre ASC'
        );
        return array_map([Producto::class, 'desdeArreglo'], $filas);
    }

    /** @return list<Producto> */
    public function obtenerPorCategoria(int $categoriaId, bool $soloConStock = false): array
    {
        $sql = 'SELECT p.*, m.nombre AS marca, c.nombre AS categoria
                FROM productos p
                INNER JOIN marcas m ON p.marca_id = m.id
                INNER JOIN categorias c ON p.categoria_id = c.id
                WHERE p.categoria_id = ?';
        if ($soloConStock) {
            $sql .= ' AND p.stock > 0';
        }
        $sql .= ' ORDER BY p.stock DESC, p.nombre ASC';

        return array_map([Producto::class, 'desdeArreglo'], $this->consultarTodas($sql, [$categoriaId]));
    }

    /** @return list<Producto> */
    public function obtenerEnAlmacen(): array
    {
        $filas = $this->consultarTodas(
            'SELECT p.*, m.nombre AS marca, c.nombre AS categoria
             FROM productos p
             INNER JOIN marcas m ON p.marca_id = m.id
             INNER JOIN categorias c ON p.categoria_id = c.id
             WHERE p.stock > 0
             ORDER BY c.orden ASC, p.nombre ASC'
        );
        return array_map([Producto::class, 'desdeArreglo'], $filas);
    }

    /** @return list<Producto> */
    public function obtenerStockBajo(): array
    {
        $filas = $this->consultarTodas(
            'SELECT p.*, m.nombre AS marca, c.nombre AS categoria
             FROM productos p
             INNER JOIN marcas m ON p.marca_id = m.id
             INNER JOIN categorias c ON p.categoria_id = c.id
             WHERE p.activo = 1 AND p.stock <= p.stock_minimo
             ORDER BY p.stock ASC, p.nombre ASC'
        );
        return array_map([Producto::class, 'desdeArreglo'], $filas);
    }

    public function obtenerPorId(int $id): Producto
    {
        $fila = $this->consultarFila(
            'SELECT p.*, m.nombre AS marca, c.nombre AS categoria
             FROM productos p
             INNER JOIN marcas m ON p.marca_id = m.id
             INNER JOIN categorias c ON p.categoria_id = c.id
             WHERE p.id = ?',
            [$id]
        );
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Producto', $id);
        }
        return Producto::desdeArreglo($fila);
    }

    public function obtenerParaActualizar(int $id): Producto
    {
        $fila = $this->consultarFila(
            'SELECT p.*, m.nombre AS marca, c.nombre AS categoria
             FROM productos p
             INNER JOIN marcas m ON p.marca_id = m.id
             INNER JOIN categorias c ON p.categoria_id = c.id
             WHERE p.id = ? FOR UPDATE',
            [$id]
        );
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Producto', $id);
        }
        return Producto::desdeArreglo($fila);
    }

    public function buscarPorCodigo(string $codigo): ?Producto
    {
        $codigo = trim($codigo);
        if ($codigo === '') {
            return null;
        }
        $fila = $this->consultarFila(
            'SELECT p.*, m.nombre AS marca, c.nombre AS categoria
             FROM productos p
             INNER JOIN marcas m ON p.marca_id = m.id
             INNER JOIN categorias c ON p.categoria_id = c.id
             WHERE p.codigo_barras = ? OR p.sku = ? LIMIT 1',
            [$codigo, $codigo]
        );
        return $fila === null ? null : Producto::desdeArreglo($fila);
    }

    /**
     * @param list<int> $ids
     * @return array<int, Producto>
     */
    public function obtenerPorIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $filas = $this->consultarTodas(
            "SELECT p.*, m.nombre AS marca, c.nombre AS categoria
             FROM productos p
             INNER JOIN marcas m ON p.marca_id = m.id
             INNER JOIN categorias c ON p.categoria_id = c.id
             WHERE p.id IN ({$placeholders})",
            $ids
        );
        $mapa = [];
        foreach ($filas as $fila) {
            $prod = Producto::desdeArreglo($fila);
            $mapa[(int)$prod->getId()] = $prod;
        }
        return $mapa;
    }

    public function crear(Producto $producto): int
    {
        $this->prepararYEjecutar(
            'INSERT INTO productos (
                categoria_id, marca_id, codigo_barras, sku, nombre, modelo, color, ventiladores,
                especificaciones, precio, precio_oferta, stock, stock_minimo, ventas_totales,
                es_nuevo, destacado, imagen, activo
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $producto->getCategoriaId(),
                $producto->getMarcaId(),
                $producto->getCodigoBarras(),
                $producto->getSku(),
                $producto->getNombre(),
                $producto->getModelo(),
                $producto->getColor(),
                $producto->getVentiladores(),
                $producto->getEspecificaciones(),
                $producto->getPrecio(),
                $producto->getPrecioOferta(),
                $producto->getStock(),
                $producto->getStockMinimo(),
                $producto->getVentasTotales(),
                $producto->esNuevo() ? 1 : 0,
                $producto->esDestacado() ? 1 : 0,
                $producto->getImagen(),
                $producto->estaActivo() ? 1 : 0,
            ]
        );
        $id = $this->ultimoId();
        $producto->asignarId($id);
        return $id;
    }

    public function actualizarStockYVentas(Producto $producto): void
    {
        $this->prepararYEjecutar(
            'UPDATE productos SET stock = ?, ventas_totales = ? WHERE id = ?',
            [$producto->getStock(), $producto->getVentasTotales(), $producto->getId()]
        );
    }

    public function actualizarPrecioOferta(int $id, ?float $precioOferta): void
    {
        $this->prepararYEjecutar('UPDATE productos SET precio_oferta = ? WHERE id = ?', [$precioOferta, $id]);
    }

    public function actualizarImagen(int $id, string $rutaImagen): void
    {
        $this->prepararYEjecutar('UPDATE productos SET imagen = ? WHERE id = ?', [$rutaImagen, $id]);
    }

    /** @return array{total_registrados: int, en_almacen: int, en_oferta: int, total_nuevos: int, stock_bajo: int} */
    public function obtenerEstadisticas(): array
    {
        $fila = $this->consultarFila(
            'SELECT
                COUNT(*) AS total_registrados,
                SUM(CASE WHEN stock > 0 THEN 1 ELSE 0 END) AS en_almacen,
                SUM(CASE WHEN precio_oferta IS NOT NULL THEN 1 ELSE 0 END) AS en_oferta,
                SUM(CASE WHEN es_nuevo = 1 THEN 1 ELSE 0 END) AS total_nuevos,
                SUM(CASE WHEN activo = 1 AND stock <= stock_minimo THEN 1 ELSE 0 END) AS stock_bajo
             FROM productos'
        );

        return [
            'total_registrados' => (int)($fila['total_registrados'] ?? 0),
            'en_almacen'        => (int)($fila['en_almacen'] ?? 0),
            'en_oferta'         => (int)($fila['en_oferta'] ?? 0),
            'total_nuevos'      => (int)($fila['total_nuevos'] ?? 0),
            'stock_bajo'        => (int)($fila['stock_bajo'] ?? 0),
        ];
    }
}
