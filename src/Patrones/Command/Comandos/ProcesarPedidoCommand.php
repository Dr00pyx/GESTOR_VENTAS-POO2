<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Core\ConexionBD;
use App\Core\ConfiguracionTienda;
use App\Core\EnvLoader;
use App\Dominio\Entidades\Pedido;
use App\Dominio\Entidades\Promocion;
use App\Enums\TipoEntrega;
use App\Enums\TipoMovimientoStock;
use App\Excepciones\ValidacionException;
use App\Patrones\Builder\PedidoBuilder;
use App\Patrones\Command\ComandoAbstracto;
use App\Patrones\Observer\Eventos\PedidoCreadoEvento;
use App\Patrones\Observer\Eventos\StockActualizadoEvento;
use App\Patrones\Observer\Eventos\StockBajoEvento;
use App\Patrones\Observer\GestorEventos;
use App\Patrones\Strategy\Descuento\ContextoCalculadoraDescuento;
use App\Patrones\Strategy\Envio\FabricaEstrategiaEnvio;
use App\Patrones\Strategy\Pago\FabricaEstrategiaPago;
use App\Repositorios\CarritoRepository;
use App\Repositorios\MetodoPagoRepository;
use App\Repositorios\PagoRepository;
use App\Repositorios\PedidoRepository;
use App\Repositorios\ProductoRepository;
use App\Repositorios\PromocionRepository;

/**
 * Comando transaccional completo de Checkout:
 * Bloquea filas de inventario (FOR UPDATE), descuenta stock, aplica Strategy de descuento/envío/pago,
 * construye Pedido mediante Builder y dispara Observers de Pedido, Kardex, Auditoría y Stock Bajo.
 */
final class ProcesarPedidoCommand extends ComandoAbstracto
{
    private string $codigoGenerado = '';

    /** @param array<int, int> $itemsCarrito [productoId => cantidad] */
    public function __construct(
        private readonly ConexionBD $conexion,
        private readonly ProductoRepository $productoRepo,
        private readonly PedidoRepository $pedidoRepo,
        private readonly PagoRepository $pagoRepo,
        private readonly MetodoPagoRepository $metodoPagoRepo,
        private readonly PromocionRepository $promocionRepo,
        private readonly CarritoRepository $carritoRepo,
        private readonly GestorEventos $eventos,
        private readonly ConfiguracionTienda $config,
        private readonly array $itemsCarrito,
        private readonly string $clienteNombre,
        private readonly ?string $clienteDocumento,
        private readonly string $clienteTelefono,
        private readonly ?string $clienteCorreo,
        private readonly TipoEntrega $tipoEntrega,
        private readonly ?string $direccionEnvio,
        private readonly int $metodoPagoId,
        private readonly ?string $codigoOperacion,
        private readonly ?string $codigoCupon,
        private readonly ?int $usuarioId = null,
        private readonly ?string $notas = null
    ) {
    }

    protected function validarAntesDeEjecutar(): void
    {
        if (empty($this->itemsCarrito)) {
            throw new ValidacionException('Tu carrito está vacío. Agrega componentes antes de confirmar la compra.');
        }
        if (trim($this->clienteNombre) === '' || trim($this->clienteTelefono) === '') {
            throw new ValidacionException('El nombre completo y el número de WhatsApp/celular son obligatorios.');
        }
    }

    protected function procesar(): Pedido
    {
        $pedido = $this->conexion->ejecutarEnTransaccion(function (): Pedido {
            $metodoPago = $this->metodoPagoRepo->obtenerPorId($this->metodoPagoId);

            $cupon = null;
            if ($this->codigoCupon !== null && trim($this->codigoCupon) !== '') {
                $cupon = $this->promocionRepo->buscarPorCodigo($this->codigoCupon);
            }

            $builder = PedidoBuilder::iniciar()
                ->paraUsuario($this->usuarioId)
                ->conCliente($this->clienteNombre, $this->clienteTelefono, $this->clienteDocumento, $this->clienteCorreo)
                ->conEntrega($this->tipoEntrega, $this->direccionEnvio)
                ->conCupon($cupon)
                ->conNotas($this->notas);

            $tarifaEnvio = $this->config->obtenerFloat('envio_costo', EnvLoader::obtenerFloat('ENVIO_COSTO_FIJO', 20.0));
            $gratisDesde = $this->config->obtenerFloat('envio_gratis_desde', EnvLoader::obtenerFloat('ENVIO_GRATIS_DESDE', 1500.0));
            $fabricaEnvio = new FabricaEstrategiaEnvio($tarifaEnvio, $gratisDesde);
            $builder->conEstrategiaEnvio($fabricaEnvio->crear($this->tipoEntrega));

            $productosActualizados = [];
            $totalUnidades = 0;

            foreach ($this->itemsCarrito as $prodId => $cantidad) {
                $cant = (int)$cantidad;
                if ($cant <= 0) {
                    continue;
                }
                $producto = $this->productoRepo->obtenerParaActualizar((int)$prodId);
                $stockAnterior = $producto->getStock();
                $producto->descontarStock($cant);

                $builder->agregarProducto($producto, $cant);
                $totalUnidades += $cant;

                $productosActualizados[] = [
                    'producto'       => $producto,
                    'cantidad'       => $cant,
                    'stock_anterior' => $stockAnterior,
                ];
            }

            $minVolumen = EnvLoader::obtenerInt('DESCUENTO_VOLUMEN_MIN_ITEMS', 5);
            $pctVolumen = EnvLoader::obtenerInt('DESCUENTO_VOLUMEN_PORCENTAJE', 5);
            $builder->conCalculadoraDescuento(
                ContextoCalculadoraDescuento::seleccionarAutomatica($cupon, $totalUnidades, $minVolumen, $pctVolumen)
            );

            $pedido = $builder->construir();
            $pedidoId = $this->pedidoRepo->crear($pedido);
            $this->codigoGenerado = $pedido->getCodigoPedido();

            foreach ($productosActualizados as $info) {
                $prod = $info['producto'];
                $this->productoRepo->actualizarStockYVentas($prod);

                $this->eventos->notificar(new StockActualizadoEvento(
                    (int)$prod->getId(),
                    $prod->getNombre(),
                    TipoMovimientoStock::SalidaVenta,
                    $info['cantidad'],
                    $info['stock_anterior'],
                    $prod->getStock(),
                    $pedido->getCodigoPedido(),
                    'Venta web ' . $pedido->getCodigoPedido(),
                    $this->usuarioId
                ));

                if ($prod->estaStockBajo()) {
                    $this->eventos->notificar(new StockBajoEvento(
                        (int)$prod->getId(),
                        $prod->getSku(),
                        $prod->getNombre(),
                        $prod->getStock(),
                        $prod->getStockMinimo(),
                        $this->usuarioId
                    ));
                }
            }

            $estrategiaPago = (new FabricaEstrategiaPago())->crear($metodoPago);
            $pago = $estrategiaPago->procesar($pedido, $metodoPago, $this->codigoOperacion);
            $this->pagoRepo->crear($pago);
            $pedido->asignarPago($pago);

            $this->carritoRepo->vaciarSesion(session_id());
            $_SESSION['carrito'] = [];
            unset($_SESSION['cupon']);

            $this->eventos->notificar(new PedidoCreadoEvento(
                $pedidoId,
                $pedido->getCodigoPedido(),
                $pedido->getClienteNombre(),
                $pedido->getTotal(),
                $metodoPago->getNombre(),
                $this->usuarioId
            ));

            return $pedido;
        });

        return $pedido;
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Procesar pedido web %s (%s)', $this->codigoGenerado ?: 'nuevo', $this->clienteNombre);
    }
}
