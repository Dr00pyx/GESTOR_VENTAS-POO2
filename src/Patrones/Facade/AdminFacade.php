<?php
declare(strict_types=1);

namespace App\Patrones\Facade;

use App\Core\ConexionBD;
use App\Dominio\Entidades\Banner;
use App\Dominio\Entidades\Categoria;
use App\Dominio\Entidades\Marca;
use App\Dominio\Entidades\MovimientoInventario;
use App\Dominio\Entidades\Pago;
use App\Dominio\Entidades\Pedido;
use App\Dominio\Entidades\Producto;
use App\Dominio\Entidades\RegistroAuditoria;
use App\Enums\EstadoPedido;
use App\Patrones\Command\Comandos\ActivarOfertaCommand;
use App\Patrones\Command\Comandos\ActualizarImagenProductoCommand;
use App\Patrones\Command\Comandos\AjustarStockCommand;
use App\Patrones\Command\Comandos\CambiarEstadoPedidoCommand;
use App\Patrones\Command\Comandos\CrearBannerCommand;
use App\Patrones\Command\Comandos\DetenerOfertaCommand;
use App\Patrones\Command\Comandos\EliminarBannerCommand;
use App\Patrones\Command\Comandos\RegistrarProductoCommand;
use App\Patrones\Command\Comandos\VerificarPagoCommand;
use App\Patrones\Command\InvocadorComandos;
use App\Patrones\Observer\GestorEventos;
use App\Repositorios\AuditoriaRepository;
use App\Repositorios\BannerRepository;
use App\Repositorios\CategoriaRepository;
use App\Repositorios\MarcaRepository;
use App\Repositorios\MovimientoInventarioRepository;
use App\Repositorios\PagoRepository;
use App\Repositorios\PedidoRepository;
use App\Repositorios\ProductoRepository;
use App\Servicios\GestorArchivos;

/**
 * Patrón Facade: unifica toda la administración de catálogo, inventario, pedidos, banners y auditoría.
 */
final class AdminFacade
{
    public function __construct(
        private readonly ConexionBD $conexion,
        private readonly ProductoRepository $productoRepo,
        private readonly CategoriaRepository $categoriaRepo,
        private readonly MarcaRepository $marcaRepo,
        private readonly BannerRepository $bannerRepo,
        private readonly PedidoRepository $pedidoRepo,
        private readonly PagoRepository $pagoRepo,
        private readonly MovimientoInventarioRepository $movimientoRepo,
        private readonly AuditoriaRepository $auditoriaRepo,
        private readonly GestorArchivos $gestorArchivos,
        private readonly InvocadorComandos $invocador,
        private readonly GestorEventos $eventos
    ) {
    }

    /** @return array<string, mixed> */
    public function obtenerResumenDashboard(): array
    {
        return [
            'productos'   => $this->productoRepo->obtenerEstadisticas(),
            'pedidos'     => $this->pedidoRepo->obtenerMetricas(),
            'stock_bajo'  => $this->productoRepo->obtenerStockBajo(),
            'auditoria'   => $this->auditoriaRepo->obtenerRecientes(8),
            'observadores'=> $this->eventos->obtenerObservadoresActivos(),
        ];
    }

    /** @return list<Categoria> */
    public function obtenerCategorias(): array { return $this->categoriaRepo->obtenerTodos(); }

    /** @return list<Marca> */
    public function obtenerMarcas(): array { return $this->marcaRepo->obtenerTodos(); }

    /** @return list<Producto> */
    public function obtenerProductosPorCategoria(int $categoriaId): array
    {
        return $this->productoRepo->obtenerPorCategoria($categoriaId);
    }

    /** @return list<Producto> */
    public function obtenerProductosEnAlmacen(): array
    {
        return $this->productoRepo->obtenerEnAlmacen();
    }

    public function buscarPorCodigoEscaner(string $codigo): ?Producto
    {
        return $this->productoRepo->buscarPorCodigo($codigo);
    }

    public function actualizarImagenProducto(int $productoId, array $archivoFoto): string
    {
        return (string)$this->invocador->ejecutar(
            new ActualizarImagenProductoCommand($this->productoRepo, $this->gestorArchivos, $productoId, $archivoFoto)
        );
    }

    public function registrarProducto(array $datos, ?array $archivoFoto, ?int $usuarioId): Producto
    {
        return $this->invocador->ejecutar(
            new RegistrarProductoCommand($this->conexion, $this->productoRepo, $this->gestorArchivos, $this->eventos, $datos, $archivoFoto, $usuarioId)
        );
    }

    public function ajustarStock(int $productoId, int $delta, ?int $usuarioId, string $motivo = 'Ajuste manual'): int
    {
        return (int)$this->invocador->ejecutar(
            new AjustarStockCommand($this->conexion, $this->productoRepo, $this->eventos, $productoId, $delta, $usuarioId, $motivo)
        );
    }

    public function puedeDeshacerAjuste(): bool { return $this->invocador->puedeDeshacer(); }
    public function descripcionUltimoDeshacer(): ?string { return $this->invocador->descripcionUltimoDeshacer(); }
    public function deshacerUltimoAjuste(): int { return (int)$this->invocador->deshacerUltimo(); }
    public function obtenerHistorialComandos(): array { return $this->invocador->obtenerHistorial(); }

    public function activarOferta(int $productoId, int $porcentaje, ?int $usuarioId): float
    {
        return (float)$this->invocador->ejecutar(
            new ActivarOfertaCommand($this->productoRepo, $this->eventos, $productoId, $porcentaje, $usuarioId)
        );
    }

    public function detenerOferta(int $productoId, ?int $usuarioId): void
    {
        $this->invocador->ejecutar(
            new DetenerOfertaCommand($this->productoRepo, $this->eventos, $productoId, $usuarioId)
        );
    }

    /** @return list<Banner> */
    public function obtenerBannersPorPosicion(string $posicion): array
    {
        return $this->bannerRepo->obtenerPorPosicion($posicion);
    }

    /** @return list<Banner> */
    public function obtenerTodosBanners(): array
    {
        return $this->bannerRepo->obtenerTodos();
    }

    public function crearBanner(array $datos, ?array $archivoImagen): Banner
    {
        $precio = isset($datos['precio_destacado']) && $datos['precio_destacado'] !== ''
            ? (float)$datos['precio_destacado']
            : null;

        return $this->invocador->ejecutar(new CrearBannerCommand(
            $this->bannerRepo,
            $this->gestorArchivos,
            (string)($datos['posicion'] ?? 'slider_principal'),
            trim((string)($datos['etiqueta'] ?? '')) ?: null,
            (string)($datos['titulo'] ?? ''),
            trim((string)($datos['subtitulo'] ?? '')) ?: null,
            $precio,
            trim((string)($datos['enlace'] ?? 'productos.php')),
            (int)($datos['orden'] ?? 1),
            $archivoImagen
        ));
    }

    public function alternarEstadoBanner(int $bannerId): void
    {
        $this->bannerRepo->alternarActivo($bannerId);
    }

    public function eliminarBanner(int $bannerId): void
    {
        $this->invocador->ejecutar(new EliminarBannerCommand($this->bannerRepo, $bannerId));
    }

    /** @return list<Pedido> */
    public function obtenerPedidos(?string $estado = null): array
    {
        return $this->pedidoRepo->obtenerTodos($estado);
    }

    public function cambiarEstadoPedido(int $pedidoId, EstadoPedido $nuevoEstado, ?int $usuarioId): Pedido
    {
        return $this->invocador->ejecutar(
            new CambiarEstadoPedidoCommand($this->conexion, $this->pedidoRepo, $this->productoRepo, $this->eventos, $pedidoId, $nuevoEstado, $usuarioId)
        );
    }

    public function verificarPago(int $pagoId, bool $aprobar, ?string $observacion, ?int $usuarioId): Pago
    {
        return $this->invocador->ejecutar(
            new VerificarPagoCommand($this->conexion, $this->pagoRepo, $this->pedidoRepo, $this->eventos, $pagoId, $aprobar, $observacion, $usuarioId)
        );
    }

    /** @return list<MovimientoInventario> */
    public function obtenerKardexReciente(int $limite = 80): array
    {
        return $this->movimientoRepo->obtenerRecientes($limite);
    }

    /** @return list<RegistroAuditoria> */
    public function obtenerAuditoriaReciente(int $limite = 100): array
    {
        return $this->auditoriaRepo->obtenerRecientes($limite);
    }
}
