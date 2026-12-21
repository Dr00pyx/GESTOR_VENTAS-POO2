<?php
declare(strict_types=1);

namespace App\Patrones\Facade;

use App\Core\ConexionBD;
use App\Core\ConfiguracionTienda;
use App\Core\EnvLoader;
use App\Dominio\Entidades\Categoria;
use App\Dominio\Entidades\Marca;
use App\Dominio\Entidades\MetodoPago;
use App\Dominio\Entidades\Pedido;
use App\Dominio\Entidades\Producto;
use App\Dominio\Entidades\Promocion;
use App\Enums\TipoEntrega;
use App\Patrones\Builder\FiltroCatalogoBuilder;
use App\Patrones\Command\Comandos\ActualizarCarritoCommand;
use App\Patrones\Command\Comandos\AgregarAlCarritoCommand;
use App\Patrones\Command\Comandos\AplicarCuponCommand;
use App\Patrones\Command\Comandos\ProcesarPedidoCommand;
use App\Patrones\Command\Comandos\VaciarCarritoCommand;
use App\Patrones\Command\InvocadorComandos;
use App\Patrones\Observer\GestorEventos;
use App\Patrones\Strategy\Descuento\ContextoCalculadoraDescuento;
use App\Patrones\Strategy\Envio\FabricaEstrategiaEnvio;
use App\Repositorios\BannerRepository;
use App\Repositorios\CarritoRepository;
use App\Repositorios\CategoriaRepository;
use App\Repositorios\MarcaRepository;
use App\Repositorios\MetodoPagoRepository;
use App\Repositorios\PagoRepository;
use App\Repositorios\PedidoRepository;
use App\Repositorios\ProductoRepository;
use App\Repositorios\PromocionRepository;

/**
 * Patrón Facade: simplifica la interacción de las vistas públicas y carrito
 * orquestando Repositories, Builders, Strategies, Commands y Observers.
 */
final class TiendaFacade
{
    public function __construct(
        private readonly ConexionBD $conexion,
        private readonly ConfiguracionTienda $config,
        private readonly CategoriaRepository $categoriaRepo,
        private readonly MarcaRepository $marcaRepo,
        private readonly BannerRepository $bannerRepo,
        private readonly ProductoRepository $productoRepo,
        private readonly PromocionRepository $promocionRepo,
        private readonly CarritoRepository $carritoRepo,
        private readonly MetodoPagoRepository $metodoPagoRepo,
        private readonly PedidoRepository $pedidoRepo,
        private readonly PagoRepository $pagoRepo,
        private readonly InvocadorComandos $invocador,
        private readonly GestorEventos $eventos
    ) {
    }

    /** @return list<Categoria> */
    public function obtenerCategoriasActivas(): array
    {
        return $this->categoriaRepo->obtenerActivas();
    }

    /** @return list<Marca> */
    public function obtenerMarcasActivas(): array
    {
        return $this->marcaRepo->obtenerActivas();
    }

    /** @return list<array<string, mixed>> */
    public function construirSlidesPortada(): array
    {
        $moneda = $this->config->obtener('moneda', 'S/');
        $slides = [];

        foreach ($this->bannerRepo->obtenerActivos() as $banner) {
            $slides[] = [
                'etiqueta' => $banner->getEtiqueta() ?: ($banner->getPosicion() === 'combo_doble' ? 'COMBO DESTACADO' : 'CAMPAÑA'),
                'titulo'   => $banner->getTitulo(),
                'detalle'  => $banner->getSubtitulo() ?? '',
                'precio'   => $banner->getPrecioDestacado(),
                'imagen'   => $banner->getImagen(),
                'enlace'   => $banner->getEnlace(),
                'boton'    => 'Ver promoción',
            ];
        }

        $ofertas = $this->productoRepo->buscarCatalogo(
            FiltroCatalogoBuilder::crear()->conFiltroEspecial('ofertas')->conLimite(2)->construir()
        );
        foreach ($ofertas as $of) {
            $slides[] = [
                'etiqueta' => 'OFERTA ESPECIAL',
                'titulo'   => $of->getNombre(),
                'detalle'  => ($of->getEspecificaciones() ?? '') . ' • Antes: ' . $moneda . ' ' . number_format($of->getPrecio(), 2),
                'precio'   => $of->getPrecioOferta(),
                'imagen'   => $of->getImagen(),
                'enlace'   => 'productos.php?filtro=ofertas',
                'boton'    => 'Ver todas las ofertas',
            ];
        }

        $nuevos = $this->productoRepo->buscarCatalogo(
            FiltroCatalogoBuilder::crear()->conFiltroEspecial('nuevo')->conLimite(2)->construir()
        );
        foreach ($nuevos as $nv) {
            $slides[] = [
                'etiqueta' => 'NUEVO INGRESO',
                'titulo'   => $nv->getNombre(),
                'detalle'  => $nv->getEspecificaciones() ?? '',
                'precio'   => $nv->obtenerPrecioFinal(),
                'imagen'   => $nv->getImagen(),
                'enlace'   => 'productos.php?filtro=nuevo',
                'boton'    => 'Explorar novedades',
            ];
        }

        return $slides;
    }

    /** @return array{productos: list<Producto>, titulo: string} */
    public function buscarCatalogo(int $categoriaId, int $marcaId, string $filtro, string $busqueda, string $orden): array
    {
        $titulo = 'Catálogo Completo de Componentes';
        if ($categoriaId > 0) {
            foreach ($this->obtenerCategoriasActivas() as $c) {
                if ((int)$c->getId() === $categoriaId) {
                    $titulo = $c->getNombre();
                    break;
                }
            }
        }
        if ($filtro === 'ofertas') {
            $titulo = 'Ofertas Especiales';
        } elseif ($filtro === 'nuevo') {
            $titulo = 'Nuevos Ingresos';
        }
        if ($busqueda !== '') {
            $titulo = 'Búsqueda: "' . $busqueda . '"';
        }

        $criterios = FiltroCatalogoBuilder::crear()
            ->deCategoria($categoriaId)
            ->deMarca($marcaId)
            ->conFiltroEspecial($filtro)
            ->conBusqueda($busqueda)
            ->ordenadoPor($orden)
            ->construir();

        return [
            'productos' => $this->productoRepo->buscarCatalogo($criterios),
            'titulo'    => $titulo,
        ];
    }

    public function obtenerProductoDetalle(int $productoId): Producto
    {
        return $this->productoRepo->obtenerPorId($productoId);
    }

    public function totalItemsCarrito(): int
    {
        $carrito = $this->sincronizarCarritoSesion();
        return array_sum($carrito);
    }

    /** @return array<int, int> */
    public function sincronizarCarritoSesion(): array
    {
        if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
            $desdeBd = $this->carritoRepo->obtenerCantidadesPorSesion(session_id());
            $_SESSION['carrito'] = $desdeBd;
        }
        return $_SESSION['carrito'];
    }

    /** @return array{ok: true, total_items: int, producto: string, cantidad_actual: int} */
    public function agregarAlCarrito(int $productoId, int $cantidad = 1): array
    {
        $this->sincronizarCarritoSesion();
        $usuarioId = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
        return $this->invocador->ejecutar(
            new AgregarAlCarritoCommand($this->productoRepo, $this->carritoRepo, $productoId, $cantidad, $usuarioId)
        );
    }

    public function actualizarCantidadCarrito(int $productoId, int $cantidad): int
    {
        $this->sincronizarCarritoSesion();
        $usuarioId = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
        return (int)$this->invocador->ejecutar(
            new ActualizarCarritoCommand($this->productoRepo, $this->carritoRepo, $productoId, $cantidad, $usuarioId)
        );
    }

    public function vaciarCarrito(): void
    {
        $this->invocador->ejecutar(new VaciarCarritoCommand($this->carritoRepo));
    }

    public function aplicarCupon(string $codigo): Promocion
    {
        $resumen = $this->obtenerResumenCarrito();
        return $this->invocador->ejecutar(
            new AplicarCuponCommand($this->promocionRepo, $codigo, $resumen['subtotal'])
        );
    }

    /**
     * @return array{
     *   items: list<array{producto: Producto, cantidad: int, precio_unit: float, subtotal: float}>,
     *   total_unidades: int,
     *   subtotal: float,
     *   descuento: float,
     *   estrategia_descuento: string,
     *   envio_estimado_domicilio: float,
     *   envio_gratis_desde: float,
     *   total_recojo: float,
     *   total_domicilio: float,
     *   cupon: ?Promocion
     * }
     */
    public function obtenerResumenCarrito(): array
    {
        $carritoMap = $this->sincronizarCarritoSesion();
        $items = [];
        $subtotal = 0.0;
        $totalUnidades = 0;

        if (!empty($carritoMap)) {
            $productos = $this->productoRepo->obtenerPorIds(array_keys($carritoMap));
            foreach ($carritoMap as $prodId => $cant) {
                if (!isset($productos[$prodId]) || $cant <= 0) {
                    continue;
                }
                $prod = $productos[$prodId];
                $precioUnit = $prod->obtenerPrecioFinal();
                $sub = round($precioUnit * $cant, 2);
                $subtotal += $sub;
                $totalUnidades += $cant;

                $items[] = [
                    'producto'    => $prod,
                    'cantidad'    => $cant,
                    'precio_unit' => $precioUnit,
                    'subtotal'    => $sub,
                ];
            }
        }

        $subtotal = round($subtotal, 2);
        $cupon = null;
        if (!empty($_SESSION['cupon']['codigo_cupon'])) {
            $cupon = $this->promocionRepo->buscarPorCodigo((string)$_SESSION['cupon']['codigo_cupon']);
        }

        $minVolumen = EnvLoader::obtenerInt('DESCUENTO_VOLUMEN_MIN_ITEMS', 5);
        $pctVolumen = EnvLoader::obtenerInt('DESCUENTO_VOLUMEN_PORCENTAJE', 5);
        $calc = ContextoCalculadoraDescuento::seleccionarAutomatica($cupon, $totalUnidades, $minVolumen, $pctVolumen);

        $descuento = 0.0;
        $descEtiqueta = 'Sin descuento';
        if ($subtotal > 0) {
            try {
                $descuento = min($subtotal, $calc->calcular($subtotal, $totalUnidades, $cupon));
                $descEtiqueta = $calc->obtenerEstrategia()->obtenerDescripcion();
            } catch (\Throwable) {
                unset($_SESSION['cupon']);
                $cupon = null;
                $calcFallback = ContextoCalculadoraDescuento::seleccionarAutomatica(null, $totalUnidades, $minVolumen, $pctVolumen);
                $descuento = min($subtotal, $calcFallback->calcular($subtotal, $totalUnidades, null));
                $descEtiqueta = $calcFallback->obtenerEstrategia()->obtenerDescripcion();
            }
        }

        $baseEnvio = max(0.0, $subtotal - $descuento);
        $tarifaEnvio = $this->config->obtenerFloat('envio_costo', EnvLoader::obtenerFloat('ENVIO_COSTO_FIJO', 20.0));
        $gratisDesde = $this->config->obtenerFloat('envio_gratis_desde', EnvLoader::obtenerFloat('ENVIO_GRATIS_DESDE', 1500.0));
        $fabricaEnvio = new FabricaEstrategiaEnvio($tarifaEnvio, $gratisDesde);

        $envioDom = $subtotal > 0 ? $fabricaEnvio->crear(TipoEntrega::EnvioDomicilio)->calcularCosto($baseEnvio) : 0.0;

        return [
            'items'                    => $items,
            'total_unidades'           => $totalUnidades,
            'subtotal'                 => $subtotal,
            'descuento'                => $descuento,
            'estrategia_descuento'     => $descEtiqueta,
            'envio_estimado_domicilio' => $envioDom,
            'envio_gratis_desde'       => $gratisDesde,
            'total_recojo'             => round($baseEnvio, 2),
            'total_domicilio'          => round($baseEnvio + $envioDom, 2),
            'cupon'                    => $cupon,
        ];
    }

    /** @return list<MetodoPago> */
    public function obtenerMetodosPagoActivos(): array
    {
        return $this->metodoPagoRepo->obtenerActivos();
    }

    public function procesarCheckout(array $datos): Pedido
    {
        $carritoMap = $this->sincronizarCarritoSesion();
        $tipoEntrega = TipoEntrega::tryFrom((string)($datos['tipo_entrega'] ?? 'recojo_tienda')) ?? TipoEntrega::RecojoTienda;
        $codigoCupon = !empty($_SESSION['cupon']['codigo_cupon']) ? (string)$_SESSION['cupon']['codigo_cupon'] : null;
        $usuarioId = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;

        return $this->invocador->ejecutar(new ProcesarPedidoCommand(
            $this->conexion,
            $this->productoRepo,
            $this->pedidoRepo,
            $this->pagoRepo,
            $this->metodoPagoRepo,
            $this->promocionRepo,
            $this->carritoRepo,
            $this->eventos,
            $this->config,
            $carritoMap,
            (string)($datos['cliente_nombre'] ?? ''),
            $datos['cliente_documento'] ?? null,
            (string)($datos['cliente_telefono'] ?? ''),
            $datos['cliente_correo'] ?? null,
            $tipoEntrega,
            $datos['direccion_envio'] ?? null,
            (int)($datos['metodo_pago_id'] ?? 1),
            $datos['codigo_operacion'] ?? null,
            $codigoCupon,
            $usuarioId,
            $datos['notas'] ?? null
        ));
    }

    public function consultarPedidoPorCodigo(string $codigo): Pedido
    {
        return $this->pedidoRepo->obtenerPorCodigo($codigo);
    }
}
